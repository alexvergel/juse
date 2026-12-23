<?php

namespace Tests\Feature\Filament;

use App\Exports\AuditLogExport;
use App\Filament\Pages\GlobalQuotationSettings;
use App\Models\MasterClient;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_downloads_an_excel_export_with_the_active_filters(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $matchingActivity = Activity::query()->create([
            'log_name' => 'default',
            'description' => 'Usuario creado',
            'subject_type' => User::class,
            'subject_id' => $admin->getKey(),
            'causer_type' => User::class,
            'causer_id' => $admin->getKey(),
            'event' => 'created',
            'properties' => [],
            'created_at' => '2026-03-01 10:00:00',
            'updated_at' => '2026-03-01 10:00:00',
        ]);
        Activity::query()->create([
            'log_name' => 'default',
            'description' => 'Usuario actualizado',
            'subject_type' => User::class,
            'subject_id' => $admin->getKey(),
            'causer_type' => User::class,
            'causer_id' => $admin->getKey(),
            'event' => 'updated',
            'properties' => [],
            'created_at' => '2026-02-28 10:00:00',
            'updated_at' => '2026-02-28 10:00:00',
        ]);
        Excel::fake();
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(GlobalQuotationSettings::class)
            ->set('dateFrom', '2026-03-01')
            ->set('dateTo', '2026-03-01')
            ->set('actor', $admin->email)
            ->set('subjectType', User::class)
            ->set('event', 'created')
            ->call('export');

        Excel::assertDownloaded('auditoria.xlsx', fn (AuditLogExport $export): bool => $export
            ->query()
            ->pluck('id')
            ->all() === [$matchingActivity->getKey()]);
    }

    public function test_invalid_audit_dates_are_rejected_before_export(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(GlobalQuotationSettings::class)
            ->set('dateFrom', 'not-a-date')
            ->call('export')
            ->assertHasErrors(['dateFrom' => 'date']);
    }

    public function test_audit_filters_can_be_cleared_from_configuration(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(GlobalQuotationSettings::class)
            ->set('dateFrom', '2026-03-01')
            ->set('dateTo', '2026-03-02')
            ->set('actor', 'administrador')
            ->set('subjectType', User::class)
            ->set('event', 'created')
            ->call('clearFilters')
            ->assertSet('dateFrom', null)
            ->assertSet('dateTo', null)
            ->assertSet('actor', null)
            ->assertSet('subjectType', null)
            ->assertSet('event', null);
    }

    public function test_live_audit_filters_update_results_and_hide_excel_export(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        foreach (['created', 'updated'] as $event) {
            Activity::query()->create([
                'log_name' => 'default',
                'description' => $event,
                'subject_type' => MasterClient::class,
                'subject_id' => 1,
                'causer_type' => User::class,
                'causer_id' => $admin->getKey(),
                'event' => $event,
                'properties' => [],
            ]);
        }

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(GlobalQuotationSettings::class)
            ->assertSee('wire:model.live="dateFrom"', false)
            ->assertSee('wire:model.live="dateTo"', false)
            ->assertSee('wire:model.live.debounce.300ms="actor"', false)
            ->assertSee('wire:model.live="event"', false)
            ->assertSee('wire:model.live="subjectType"', false)
            ->assertDontSeeText('Exportar Excel')
            ->set('activeSection', 'auditoria')
            ->set('subjectType', MasterClient::class)
            ->assertSeeText('2 registros')
            ->set('event', 'created')
            ->assertSet('activeSection', 'auditoria')
            ->assertSeeText('1 registro')
            ->set('event', 'updated')
            ->assertSet('activeSection', 'auditoria')
            ->assertSeeText('1 registro');
    }

    public function test_audit_log_shows_readable_subject_type_labels(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        Activity::query()->create([
            'log_name' => 'default',
            'description' => 'created',
            'subject_type' => User::class,
            'subject_id' => $admin->getKey(),
            'causer_type' => User::class,
            'causer_id' => $admin->getKey(),
            'event' => 'created',
            'properties' => [],
        ]);
        Activity::query()->create([
            'log_name' => 'default',
            'description' => 'created',
            'subject_type' => MasterClient::class,
            'subject_id' => 1,
            'causer_type' => User::class,
            'causer_id' => $admin->getKey(),
            'event' => 'created',
            'properties' => [],
        ]);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(GlobalQuotationSettings::class)
            ->assertSee('<option value="'.User::class.'">Usuario</option>', false)
            ->assertSee('<option value="'.MasterClient::class.'">Cliente maestro</option>', false)
            ->assertDontSee('<option value="'.User::class.'">'.User::class.'</option>', false)
            ->assertDontSee('<td class="fi-ta-cell">created</td>', false)
            ->assertSeeText('Desliza la tabla horizontalmente para ver todos los campos.');
    }

    public function test_audit_export_uses_the_same_readable_labels_as_the_page(): void
    {
        $activity = new Activity([
            'description' => 'created',
            'subject_type' => MasterClient::class,
            'event' => 'created',
        ]);
        $activity->created_at = Carbon::create(2026, 3, 1, 10, 0, 0);
        $activity->setRelation('causer', null);
        $export = new AuditLogExport(Activity::query());

        $this->assertSame(
            ['Fecha', 'Usuario', 'Acción', 'Registro', 'Detalle'],
            $export->headings(),
        );
        $this->assertSame(
            ['01/03/2026 10:00:00', 'Sistema', 'creó', 'Cliente maestro', '-'],
            $export->map($activity),
        );

        $activity->description = 'Se actualizó el nombre';

        $this->assertSame('Se actualizó el nombre', $export->map($activity)[4]);
    }

    public function test_empty_audit_results_are_readable_without_a_scroll_region(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(GlobalQuotationSettings::class)
            ->set('dateFrom', '2099-01-01')
            ->assertSeeText('No hay registros de auditoría que coincidan con los filtros aplicados.')
            ->assertDontSee('aria-label="Tabla de operaciones"', false)
            ->assertDontSee('Desliza la tabla horizontalmente', false);
    }

    public function test_legacy_audit_page_redirects_to_the_configuration_audit_section(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        $this->get('/administracion/auditoria')
            ->assertRedirect(GlobalQuotationSettings::getUrl().'#auditoria');
    }
}
