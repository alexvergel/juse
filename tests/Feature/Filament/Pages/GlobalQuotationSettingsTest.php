<?php

namespace Tests\Feature\Filament\Pages;

use App\Filament\Pages\BackupManager;
use App\Filament\Pages\GlobalQuotationSettings;
use App\Filament\Resources\Companies\Pages\CreateCompany;
use App\Filament\Resources\Companies\Pages\EditCompany;
use App\Models\Company;
use App\Models\QuotationSetting;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class GlobalQuotationSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_restoring_settings_requires_a_new_review_and_confirmation(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');
        QuotationSetting::current()->update(['quotation_layout' => 'Estándar', 'exchange_rate' => 3.8]);
        $page = Livewire::test(GlobalQuotationSettings::class)
            ->set('data.quotation_layout', 'Compacta')->call('reviewChanges')->call('save')
            ->assertHasNoFormErrors();
        $id = Activity::where('log_name', 'configuracion')->sole()->id;
        $page->call('restoreVersion', $id)->assertSet('data.quotation_layout', 'Estándar')->call('save');
        $this->assertSame('Compacta', QuotationSetting::current()->quotation_layout);
        $page->call('reviewChanges')->call('save')->assertHasNoFormErrors();
        $this->assertSame('Estándar', QuotationSetting::current()->quotation_layout);
    }

    public function test_global_quotation_settings_update_all_companies_and_new_companies(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $firstCompany = Company::query()->create(['legal_name' => 'Empresa A']);
        $secondCompany = Company::query()->create(['legal_name' => 'Empresa B']);
        Company::query()->whereKey($firstCompany->getKey())->update([
            'quotation_layout' => 'antigua-a',
            'tax_rate' => 12,
            'product_block_days' => 3,
        ]);
        Company::query()->whereKey($secondCompany->getKey())->update([
            'quotation_layout' => 'antigua-b',
            'tax_rate' => 15,
            'product_block_days' => 5,
        ]);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        $this->get('/administracion/configuracion')
            ->assertOk()
            ->assertDontSeeText('Apariencia')
            ->assertSeeText('Apartados')
            ->assertSeeText('Cotización')
            ->assertSeeText('Copias de seguridad')
            ->assertSeeText('Respaldos')
            ->assertSeeLivewire(BackupManager::class)
            ->assertSeeText('Auditoría')
            ->assertSeeText('Tipo de cambio (S/ por USD)')
            ->assertDontSee('fi-sidebar-theme-toggle', false)
            ->assertSee('role="switch"', false)
            ->assertSee('class="liq-sw"', false);

        Livewire::test(GlobalQuotationSettings::class)
            ->assertOk()
            ->fillForm([
                'quotation_layout' => 'Compacta',
                'exchange_rate' => '3.75',
                'tax_rate' => '17.5',
                'product_block_days' => 8,
            ])
            ->call('reviewChanges')
            ->assertSeeText('Confirmar actualización')
            ->call('save')
            ->assertHasNoFormErrors();

        $settings = QuotationSetting::current();
        $this->assertSame('Compacta', $settings->quotation_layout);
        $this->assertSame('3.750000', $settings->exchange_rate);
        $this->assertSame('17.50', $settings->tax_rate);
        $this->assertSame(8, $settings->product_block_days);

        foreach ([$firstCompany, $secondCompany] as $company) {
            $company->refresh();
            $this->assertSame('Compacta', $company->quotation_layout);
            $this->assertSame('17.50', $company->tax_rate);
            $this->assertSame(8, $company->product_block_days);
        }

        Livewire::test(CreateCompany::class)
            ->assertDontSeeText('Distribución de cotización')
            ->assertDontSeeText('IGV (%)')
            ->assertDontSeeText('Días de bloqueo por cliente y producto')
            ->fillForm(['legal_name' => 'Empresa C'])
            ->call('create')
            ->assertHasNoFormErrors();

        $newCompany = Company::query()->where('legal_name', 'EMPRESA C')->firstOrFail();
        $this->assertSame('Compacta', $newCompany->quotation_layout);
        $this->assertSame('17.50', $newCompany->tax_rate);
        $this->assertSame(8, $newCompany->product_block_days);

        Livewire::test(EditCompany::class, ['record' => $firstCompany->getKey()])
            ->assertDontSeeText('Distribución de cotización')
            ->assertDontSeeText('IGV (%)')
            ->assertDontSeeText('Días de bloqueo por cliente y producto');
    }

    public function test_only_super_admin_can_access_global_quotation_settings(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('catalog_manager');
        $this->actingAs($user);
        Filament::setCurrentPanel('administracion');

        $this->get('/administracion/configuracion')
            ->assertForbidden();
    }

    public function test_database_cache_repairs_legacy_settings_and_returns_an_editable_model(): void
    {
        Cache::setDefaultDriver('database');
        $key = QuotationSetting::CURRENT_CACHE_KEY;
        $original = QuotationSetting::query()->findOrFail(1);
        Cache::forever($key, $original);
        $this->assertInstanceOf(\__PHP_Incomplete_Class::class, Cache::get($key));

        $this->assertTrue(QuotationSetting::current()->is($original));
        $this->assertSame($original->getRawOriginal(), Cache::get($key));

        $cached = QuotationSetting::current();
        $this->assertTrue($cached->exists);
        $this->assertFalse($cached->isDirty());
        $this->assertSame($original->tax_rate, $cached->tax_rate);
        $cached->update(['product_block_days' => 22]);
        $this->assertFalse(Cache::has($key));
        $this->assertSame(22, QuotationSetting::current()->product_block_days);
        $this->assertDatabaseCount('quotation_settings', 1);
    }

    public function test_quotation_setting_current_is_cached_and_invalidated_on_update(): void
    {
        Cache::forget(QuotationSetting::CURRENT_CACHE_KEY);

        $settings = QuotationSetting::current();
        $this->assertTrue(Cache::has(QuotationSetting::CURRENT_CACHE_KEY));

        $settings->update(['product_block_days' => 14]);

        $fresh = QuotationSetting::current();
        $this->assertSame(14, $fresh->product_block_days);
        $this->assertSame(14, (int) Cache::get(QuotationSetting::CURRENT_CACHE_KEY)['product_block_days']);
    }

    public function test_exchange_rate_chart_and_history_table_render_recorded_changes(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create(['first_names' => 'Carlos', 'paternal_surname' => 'Pérez']);
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        QuotationSetting::current()->update(['exchange_rate' => 3.450000]);

        Livewire::test(GlobalQuotationSettings::class)
            ->set('data.exchange_rate', '3.505')
            ->call('reviewChanges')
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/administracion/configuracion')
            ->assertOk()
            ->assertSeeText('Evolución del tipo de cambio')
            ->assertSeeText('Historial de cambios del tipo de cambio')
            ->assertSeeText('S/ 3.450')
            ->assertSeeText('S/ 3.505')
            ->assertSeeText('+0.055')
            ->assertSeeText('Carlos');
    }
}
