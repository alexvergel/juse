<?php

namespace Tests\Feature;

use App\Filament\Marketing\Pages\MarketingDashboard;
use App\Filament\Sistemas\Pages\SystemsDashboard;
use App\Models\Area;
use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkspaceRecord as Record;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $company = Company::create(['legal_name' => 'Empresa Norte']);
        $area->companies()->attach($company);
        $user = User::factory()->create();
        $user->assignRole($role);
        $this->actingAs($user);
        Filament::setCurrentPanel($panel);

        return $company;
    }

    public function test_opportunities_campaigns_and_communications(): void
    {
        $company = $this->enter('marketing');
        $page = Livewire::test(MarketingDashboard::class)->assertSee('Embudo comercial')
            ->call('openTab', 'campaign')->callAction('manage', data: [
                'title' => 'Feria comercial', 'status' => 'planned', 'starts_on' => today()->toDateString(),
                'due_on' => today()->addDay()->toDateString(), 'amount' => '1250',
            ])->assertHasNoActionErrors();
        $campaign = Record::sole();
        $this->assertSame('running', $campaign->status);
        $page->call('openTab', 'lead')->callAction('manage', data: [
            'title' => 'Contacto norte', 'status' => 'new', 'segment' => 'Industria',
            'related_id' => $campaign->id, 'amount' => '120.50', 'due_on' => today()->toDateString(),
        ])->assertHasNoActionErrors()->assertSee('Contacto norte')->assertSee('120.50');
        $lead = Record::where('kind', 'lead')->sole();
        $this->assertSame(1, Record::where('kind', 'lead')->due()->count());
        $page->set('onlyDue', true)->assertSee('Contacto norte')->set('onlyDue', false);
        $page->callAction('manage', arguments: ['id' => $lead->id], data: [
            'status' => 'contacted', 'note' => 'Pidió una visita',
        ])->assertHasNoActionErrors()->mountAction('history', ['id' => $lead->id])->assertActionMounted('history');
        $this->assertStringContainsString('Pidió una visita', $page->instance()->getMountedAction()->getModalContent()->render());
        $this->assertSame($company->id, $lead->company_id);
        $this->assertSame('contacted', $lead->refresh()->status);
        $this->assertCount(2, $lead->entries);
        $this->travel(2)->days();
        $this->artisan('junova:seguimiento')->assertSuccessful();
        $this->assertSame('finished', $campaign->refresh()->status);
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
        $company = $this->enter('marketing');
        $other = Company::create(['legal_name' => 'Empresa ajena']);
        $otherRecord = Record::create(['company_id' => $other->id, 'title' => 'Campaña privada', 'kind' => 'campaign', 'status' => 'planned']);
        Livewire::test(MarketingDashboard::class)->assertDontSee('Empresa ajena')
            ->call('selectCompany', $other->id)->assertNotFound();
        Livewire::test(MarketingDashboard::class)->call('openTab', 'ticket')->assertNotFound();
        Livewire::test(MarketingDashboard::class)->call('openTab', 'campaign')
            ->mountAction('manage', ['id' => $otherRecord->id])->assertNotFound();
        Livewire::test(MarketingDashboard::class)->callAction('manage', data: [
            'title' => 'Contacto', 'status' => 'new', 'related_id' => $otherRecord->id,
        ])->assertHasActionErrors(['related_id']);
        $this->assertSame(0, Record::where('company_id', $company->id)->count());
    }
}
