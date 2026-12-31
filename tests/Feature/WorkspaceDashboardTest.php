<?php

namespace Tests\Feature;

use App\Actions\AddMarketingComment;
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

    public function test_marketing_formats_are_private_and_replacements_require_a_valid_workbook(): void
    {
        Storage::fake('local');
        $company = $this->enter('marketing');
        $other = Company::create(['legal_name' => 'Otra empresa']);
        $class = \App\Filament\Marketing\Pages\MarketingFormatsPage::class;
        $book = new \PhpOffice\PhpSpreadsheet\Spreadsheet;
        $book->getActiveSheet()->setCellValue('A1', 'Almacén');
        $file = tempnam(sys_get_temp_dir(), 'fmt');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($file);
        $contents = file_get_contents($file);
        unlink($file);
        $upload = fn () => UploadedFile::fake()->createWithContent('almacen.xlsx', $contents);
        $page = Livewire::test($class)->assertSee('Empresa Norte')->assertDontSee('Otra empresa')
            ->set('type', 'warehouse')->set('file', $upload())->call('saveFormat')->assertHasNoErrors();
        $format = \App\Models\CompanyFormat::sole();
        $this->assertSame($company->id, $format->company_id);
        $this->get(route('marketing.formats.preview', $format))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $page->set('file', UploadedFile::fake()->createWithContent('error.xlsx', 'invalid'))
            ->call('saveFormat')->assertHasErrors('file');
        $this->assertSame($format->path, $format->fresh()->path);
        $concurrent = Livewire::test($class)->set('type', 'warehouse')->set('file', $upload());
        $page->set('file', $upload())->call('saveFormat')->assertHasNoErrors();
        $replacement = $format->fresh();
        $this->assertNotSame($format->path, $replacement->path);
        $concurrent->call('saveFormat')->assertHasErrors('file');
        $this->assertSame($replacement->path, $format->fresh()->path);
        $page->set('type', 'quotation')->set('file', $upload())->call('saveFormat')->assertHasErrors('file');
        $page->set('type', 'purchase')->set('file', $upload())->call('saveFormat')->assertHasNoErrors();
        $this->assertDatabaseCount('company_formats', 2);
        $book->getActiveSheet()->fromArray([
            ['Empresa Norte', null, 'N.º de cotización:'],
            ['RUC:', null, 'Fecha:'],
            ['Moneda:'],
            ['Cliente:', null, 'RUC:'],
            ['Descripción', 'Cant.', 'P. Unitario', 'P. Total'],
            [null, null, null, null],
            ['Sub-total:'],
            ['IGV:'],
            ['Total:'],
        ]);
        $file = tempnam(sys_get_temp_dir(), 'fmt');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($file);
        $quotationFile = UploadedFile::fake()->createWithContent('cotizacion.xlsx', file_get_contents($file));
        unlink($file);
        $page->set('type', 'quotation')->set('file', $quotationFile)->call('saveFormat')
            ->assertHasNoErrors()->assertSee('Campos reconocidos')->assertSee('Cliente · B4')->assertSee('Precio · C6');
        $this->assertDatabaseCount('company_formats', 3);
        Livewire::test($class)->set('companyId', $other->id)->assertNotFound();
        auth()->user()->roles()->sole()->revokePermissionTo('marketing.companies');
        Livewire::test($class)->assertSee('Solo lectura')->call('saveFormat')->assertNotFound();
        $company->areas()->detach();
        $this->get(route('marketing.formats.preview', $format))->assertNotFound();
    }

    public function test_marketing_comments_keep_replies_with_their_resource_when_resolved_and_reopened(): void
    {
        $company = $this->enter('marketing');
        $role = auth()->user()->roles()->sole();
        $role->givePermissionTo('marketing.history');
        $args = ['type' => 'company', 'id' => $company->id, 'prefill_field' => 'logo_url'];
        $page = Livewire::test(MarketingCompaniesPage::class)
            ->mountAction('addComment', $args)
            ->assertSet('commentField', 'logo_url')
            ->set('commentBody', 'Revisar el logo del cliente')
            ->call('publishComment')->assertSet('commentBody', '')
            ->assertMountedActionModalSee('Revisar el logo del cliente');
        $thread = MarketingLinkChange::openComments()->sole();
        $this->assertSame(auth()->id(), $thread->user_id);

        $second = User::factory()->create();
        $second->assignRole($role);
        $this->actingAs($second);
        $page = Livewire::test(MarketingCompaniesPage::class)
            ->mountAction('addComment', $args)
            ->set('replyBodies.'.$thread->id, 'Listo')
            ->call('postReply', $thread->id)
            ->assertMountedActionModalSee('Listo');
        $this->assertSame(1, MarketingLinkChange::openComments()->count());
        $this->assertSame('logo_url', $thread->replies()->sole()->field);
        $this->assertSame($second->id, $thread->replies()->sole()->user_id);

        $page->call('setCommentResolved', $thread->id, true)
            ->assertMountedActionModalSee('Sin comentarios pendientes')
            ->set('showResolved', true)->assertMountedActionModalSee('Resuelto por')
            ->assertMountedActionModalSee('Listo');
        $this->assertSame($second->id, $thread->refresh()->resolved_by);
        $this->assertTrue($thread->isResolved());
        $this->assertSame(0, MarketingLinkChange::openComments()->count());
        $page->call('setCommentResolved', $thread->id, false)
            ->set('showResolved', false)->assertMountedActionModalSee('Listo');
        $this->assertFalse($thread->refresh()->isResolved());
        $this->assertNull($thread->resolved_by);
        $this->assertDatabaseCount('marketing_asset_links', 0);
    }

    public function test_marketing_comment_permissions_and_target_are_rechecked(): void
    {
        $company = $this->enter('marketing');
        $other = Company::create(['legal_name' => 'Otra empresa']);
        $comment = app(AddMarketingComment::class)->handle($company, auth()->user(), 'logo_url', 'Comentario interno del equipo');
        $args = ['type' => 'company', 'id' => $company->id];
        Livewire::test(MarketingCompaniesPage::class)->assertDontSee('mk-thread-total', false)
            ->assertDontSee('Comentario interno del equipo')->mountAction('addComment', $args)->assertNotFound();

        $role = auth()->user()->roles()->sole();
        $role->givePermissionTo('marketing.history');
        $foreign = app(AddMarketingComment::class)->handle($other, auth()->user(), 'logo_url', 'Comentario de otra ficha');
        Livewire::test(MarketingCompaniesPage::class)->mountAction('addComment', $args)
            ->assertMountedActionModalDontSee('Comentario de otra ficha')
            ->call('setCommentResolved', $foreign->id, true)->assertNotFound();
        Livewire::test(MarketingCompaniesPage::class)->mountAction('addComment', $args)
            ->set('replyBodies.'.$foreign->id, 'Listo')->call('postReply', $foreign->id)->assertNotFound();

        $page = Livewire::test(MarketingCompaniesPage::class)->mountAction('addComment', $args);
        $role->revokePermissionTo('marketing.history');
        $page->call('setCommentResolved', $comment->id, true)->assertNotFound();
        $this->assertSame(2, MarketingLinkChange::openComments()->count());
        $this->assertDatabaseCount('marketing_link_changes', 2);
    }

    public function test_client_comments_validate_text_and_prevent_late_replies(): void
    {
        $company = $this->enter('marketing');
        auth()->user()->roles()->sole()->givePermissionTo('marketing.history');
        $client = MasterClient::create(['legal_name' => 'Cliente Centro', 'tax_id' => '20123456789']);
        CompanyClient::create(['company_id' => $company->id, 'master_client_id' => $client->id]);
        $args = ['type' => 'client', 'id' => $client->id];
        $page = Livewire::test(MarketingClientsPage::class)->mountAction('addComment', $args)
            ->set('commentField', 'website_url')->call('publishComment')->assertHasErrors('commentField')
            ->set('commentField', 'seals_url')->set('commentBody', '  abc   ')->call('publishComment')->assertHasErrors('commentBody')
            ->set('commentBody', 'Verificar los sellos de Lima')->call('publishComment')
            ->set('commentField', 'logo_url')->assertMountedActionModalDontSee('Verificar los sellos de Lima')
            ->set('commentField', '')->assertMountedActionModalSee('Verificar los sellos de Lima');
        $thread = MarketingLinkChange::forTarget($client)->sole();
        $page->set('replyBodies.'.$thread->id, '   ')->call('postReply', $thread->id)
            ->assertHasErrors('replyBodies.'.$thread->id);
        $thread->update(['resolved_at' => now(), 'resolved_by' => auth()->id()]);
        $page->set('replyBodies.'.$thread->id, 'Otra respuesta')->call('postReply', $thread->id)
            ->assertHasErrors('replyBodies.'.$thread->id);
        $this->assertDatabaseCount('marketing_link_changes', 1);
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

        $company->marketingAssetLinks()->create(['notes' => 'Logo aprobado']);
        $masterClient->marketingAssetLinks()->create(['notes' => 'Sellos aprobados']);

        $page = Livewire::test(MarketingCompaniesPage::class)
            ->assertSee('Empresas')
            ->assertSee('Empresa Norte');

        $page->mountAction('editLinks', ['type' => 'company', 'id' => $company->id])
            ->assertMountedActionModalDontSee('Observaciones');
        $page->fillForm([
            'logo_url' => 'https://canva.link/logo-norte',
            'letterhead_url' => 'https://canva.link/membretada-norte',
            'seals_url' => 'https://canva.link/sellos-norte',
            'format_quotation_url' => 'https://canva.link/cotizacion-norte',
            'format_requisition_url' => 'https://canva.link/requerimiento-norte',
            'fanpage_url' => 'https://facebook.com/empresanorte',
            'brochure_url' => 'www.figma.com/file/12345/brochure',
        ])->callMountedAction()->assertHasNoActionErrors();

        $page->assertSee('https://canva.link/logo-norte', false)
            ->assertSee('https://www.figma.com/file/12345/brochure', false)
            ->assertSee('Hoja membretada')
            ->assertSee('Sellos')
            ->assertSee('Cotización')
            ->assertSee('Requerimiento')
            ->assertSee('Fanpage (Página de Facebook)')
            ->assertSee('Logo aprobado');

        Livewire::test(MarketingClientsPage::class)
            ->assertSee('Cliente Minero S.A.')
            ->mountAction('editLinks', ['type' => 'client', 'id' => $masterClient->id])
            ->assertMountedActionModalDontSee('Observaciones')
            ->fillForm([
                'seals_url' => 'https://canva.link/sellos-minero',
            ])->callMountedAction()->assertHasNoActionErrors()
            ->assertSee('Sellos aprobados')
            ->assertSee('https://canva.link/sellos-minero', false);
        Livewire::test(MarketingDashboard::class)
            ->assertSee('Empresas con enlaces')
            ->assertSee('Clientes con enlaces')
            ->assertViewHas('resourceCount', 8)
            ->assertViewHas('pendingCount', 0)
            ->assertSee('Cambios en Sellos')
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
        $company->marketingAssetLinks()->create(['logo_url' => 'https://example.org/logo', 'seals_url' => 'https://example.org/sellos']);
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
        $second->set('mountedActions.0.data.seals_url', 'example.org/sellos')->callMountedAction()->assertHasNoActionErrors();
        $this->assertDatabaseHas('marketing_asset_links', ['logo_url' => 'https://example.org/logo', 'seals_url' => 'https://example.org/sellos']);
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
            ->mountAction('editLinks', $args)->assertMountedActionModalSee('Formatos')->assertMountedActionModalSee('Presencia digital')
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
        $links->update(['seals_url' => 'https://example.org/sellos']);
        $restore->callMountedAction()->assertHasNoActionErrors();
        $this->assertSame('https://example.org/old', $links->refresh()->logo_url);
        $this->assertSame('https://example.org/sellos', $links->seals_url);
    }

    public function test_history_and_restore_check_target_scope_and_permissions(): void
    {
        $company = $this->enter('marketing');
        $args = ['type' => 'company', 'id' => $company->id];
        $company->marketingAssetLinks()->create(['seals_url' => 'https://example.org/one']);
        Livewire::test(MarketingCompaniesPage::class)
            ->callAction('editLinks', arguments: $args, data: ['seals_url' => 'example.org/two'])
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
            'seals_url' => 'https://example.org/sellos', 'updated_by' => auth()->id(),
        ]);

        Livewire::test(MarketingCompaniesPage::class)
            ->assertSet('sortBy', 'alta')->assertSeeInOrder(['Empresa Sur', 'Empresa Norte'])
            ->set('sortBy', 'nombre')->assertSeeInOrder(['Empresa Norte', 'Empresa Sur'])
            ->set('sortBy', 'reciente')->assertSeeInOrder(['Empresa Sur', 'Empresa Norte'])
            ->set('recentOnly', true)->assertSee('Empresa Sur')->assertDontSee('Empresa Norte')
            ->set('recentOnly', false)->set('resourceType', 'seals_url')
            ->assertSee('Empresa Sur')->assertDontSee('Empresa Norte')->assertSee(auth()->user()->name)
            ->set('linkStatus', 'sin')->assertSee('Empresa Norte')->assertSee('Falta Sellos')->assertDontSee('Empresa Sur')
            ->call('clearOverviewFilter')->assertSee('2 registros')->assertSet('resourceType', '')->assertSet('sortBy', 'alta');
    }

    public function test_read_only_client_listing_can_open_and_copy_all_six_links(): void
    {
        $company = $this->enter('marketing');
        $client = MasterClient::create(['legal_name' => 'Cliente Centro', 'tax_id' => '20123456789']);
        CompanyClient::create(['company_id' => $company->id, 'master_client_id' => $client->id]);
        $client->marketingAssetLinks()->create(array_fill_keys(array_keys(MarketingAssetLink::CLIENT_FIELDS), 'https://example.org/design'));
        auth()->user()->roles()->sole()->revokePermissionTo('marketing.clients');

        Livewire::test(MarketingClientsPage::class)
            ->assertSee('6 recursos')->assertSee('+2 más')->assertSee('Copiar enlace de Sellos')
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
            ->assertSee('17 registros')->assertSee('Tienda 16')->assertDontSee('Empresa Norte')
            ->call('gotoPage', 2)->assertSee('Empresa Norte')->assertDontSee('Tienda 16')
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
