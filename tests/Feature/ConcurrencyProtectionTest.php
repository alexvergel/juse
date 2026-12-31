<?php

namespace Tests\Feature;

use App\Actions\Quotations\ChangeQuotationStatus;
use App\Actions\Quotations\CreateQuotation;
use App\Actions\Valuations\RequestProductUnlock;
use App\Actions\Valuations\SaveValuation;
use App\Filament\Resources\AreaCompanyAssignments\Pages\EditAreaCompanyAssignment;
use App\Filament\Resources\Companies\Pages\EditCompany;
use App\Filament\Resources\MasterProducts\Pages\EditMasterProduct;
use App\Models\Area;
use App\Models\Company;
use App\Models\CompanyClient;
use App\Models\CompanyProduct;
use App\Models\MasterClient;
use App\Models\MasterProduct;
use App\Models\QuotationSetting;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class ConcurrencyProtectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_concurrent_edit_on_company_or_product_blocks_stale_overwrite_in_the_same_second(): void
    {
        $this->freezeTime();
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create(['legal_name' => 'Empresa Original S.A.C.']);
        $product = MasterProduct::query()->create([
            'type' => 'product',
            'code' => 'CONC-01',
            'rubro' => 'ferreteria',
            'product_category' => 'GENERAL',
            'description' => 'Producto Original',
            'unit_of_measure' => 'UND',
            'unit_weight' => '1.0000',
        ]);

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        $companyForm = Livewire::test(EditCompany::class, ['record' => $company->getKey()])
            ->fillForm(['legal_name' => 'Empresa Sobrescrita S.A.C.']);

        $company->update(['legal_name' => 'Empresa Actualizada Primero']);

        $companyForm->call('save')
            ->assertNotified('Registro modificado por otro usuario');

        $this->assertSame('Empresa Actualizada Primero', $company->refresh()->legal_name);

        $productForm = Livewire::test(EditMasterProduct::class, ['record' => $product->getKey()])
            ->fillForm(['description' => 'Producto Sobrescrito']);

        $product->update(['description' => 'Producto Editado Primero']);

        $productForm->call('save')
            ->assertNotified('Registro modificado por otro usuario');

        $this->assertSame('Producto Editado Primero', $product->refresh()->description);
    }

    public function test_only_the_first_editor_can_replace_the_same_area_assignments(): void
    {
        $this->freezeTime();
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $area = Area::where('nombre', 'Cotización')->firstOrFail();
        $first = Company::create(['legal_name' => 'Primera']);
        $second = Company::create(['legal_name' => 'Segunda']);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        $form = fn () => Livewire::test(EditAreaCompanyAssignment::class, ['record' => $area->id]);
        $winner = $form()->fillForm(['companies' => [$first->id]]);
        $stale = $form()->fillForm(['companies' => [$second->id]]);
        $winner->call('save', false)->assertHasNoFormErrors();
        $stale->call('save')->assertNotified('Registro modificado por otro usuario');

        $this->assertSame([$first->id], $area->companies()->get()->modelKeys());
        $this->assertDatabaseCount('notifications', 1);

        // El formulario que guardó correctamente puede continuar sin recargar.
        $winner->fillForm(['companies' => [$second->id]])->call('save', false)->assertHasNoFormErrors();
        $this->assertSame([$second->id], $area->companies()->get()->modelKeys());
    }

    public function test_unlock_request_cannot_be_approved_twice_or_consumed_twice(): void
    {
        $this->seed(AccessControlSeeder::class);
        QuotationSetting::current()->update(['exchange_rate' => '3.750000']);
        $company = Company::query()->create(['legal_name' => 'Empresa Concurrencia S.A.C.']);
        $area = Area::query()->where('nombre', 'Cotización')->firstOrFail();
        $area->companies()->syncWithoutDetaching([$company->getKey()]);

        $salesRole = Role::query()->where('name', 'ventas')->where('guard_name', 'web')->firstOrFail();
        $salesRole->update(['area_id' => $area->getKey()]);
        $employee = User::factory()->create();
        $employee->assignRole($salesRole);

        $supervisorRole = Role::create([
            'name' => 'encargado_concurrencia',
            'guard_name' => 'web',
            'area_id' => $area->getKey(),
        ]);
        $supervisorRole->syncPermissions(['valuations.view', 'valuations.view_team', 'valuations.unlock_approve', 'valuations.create']);
        $supervisorA = User::factory()->create();
        $supervisorA->assignRole($supervisorRole);
        $supervisorB = User::factory()->create();
        $supervisorB->assignRole($supervisorRole);

        $masterClient = MasterClient::query()->create(['legal_name' => 'Cliente Concurrencia S.A.', 'tax_id' => '20987654321']);
        $client = CompanyClient::query()->create(['company_id' => $company->id, 'master_client_id' => $masterClient->id]);
        $masterProduct = MasterProduct::query()->create([
            'type' => 'product',
            'code' => 'LOCK-01',
            'rubro' => 'ferreteria',
            'product_category' => 'GENERAL',
            'description' => 'Taladro Industrial',
            'unit_of_measure' => 'UND',
            'unit_weight' => '2.0000',
        ]);
        $product = CompanyProduct::query()->create([
            'company_id' => $company->id,
            'master_product_id' => $masterProduct->id,
            'price' => '150.0000',
            'currency' => 'PEN',
        ]);

        $valuationData = [
            'company_id' => $company->id,
            'company_client_id' => $client->id,
            'exchange_rate' => '3.750000',
            'items' => [['company_product_id' => $product->id, 'quantity' => '1']],
        ];

        app(SaveValuation::class)->handle($employee, $valuationData);

        $unlockRequest = app(RequestProductUnlock::class)->handle(
            $employee,
            $company->id,
            $client->id,
            $product->id,
            'Cliente solicita cotizar nuevamente por cambio de obra',
        );

        // First supervisor approves
        $this->actingAs($supervisorA)
            ->get(route('cotizacion.unlock-requests.approve', $unlockRequest))
            ->assertRedirect();

        // Second supervisor tries to reject or approve the same request
        $this->actingAs($supervisorB)
            ->post(route('cotizacion.unlock-requests.reject', $unlockRequest))
            ->assertRedirect();

        $this->assertSame('approved', $unlockRequest->refresh()->status);
        $this->assertSame($supervisorA->id, (int) $unlockRequest->approved_by);
        $this->assertSame(1, $employee->notifications()->count());

        // Employee consumes the approved unlock request once
        app(SaveValuation::class)->handle($employee, $valuationData);

        // Second attempt without a new approval must be rejected
        try {
            app(SaveValuation::class)->handle($employee, $valuationData);
            $this->fail('El mismo desbloqueo aprobado no debe consumirse dos veces.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('items.0.company_product_id', $exception->errors());
        }
    }

    public function test_concurrent_quotation_status_transition_rejects_stale_state(): void
    {
        $this->seed(AccessControlSeeder::class);
        QuotationSetting::current()->update(['exchange_rate' => '3.750000']);
        $company = Company::query()->create(['legal_name' => 'Empresa Estados S.A.C.']);
        $area = Area::query()->where('nombre', 'Cotización')->firstOrFail();
        $area->companies()->syncWithoutDetaching([$company->getKey()]);

        $salesRole = Role::query()->where('name', 'ventas')->where('guard_name', 'web')->firstOrFail();
        $salesRole->update(['area_id' => $area->getKey()]);
        $user = User::factory()->create();
        $user->assignRole($salesRole);

        $masterClient = MasterClient::query()->create(['legal_name' => 'Cliente Estado S.A.', 'tax_id' => '20111222333']);
        $client = CompanyClient::query()->create(['company_id' => $company->id, 'master_client_id' => $masterClient->id]);
        $masterProduct = MasterProduct::query()->create([
            'type' => 'product',
            'code' => 'EST-01',
            'rubro' => 'ferreteria',
            'product_category' => 'GENERAL',
            'description' => 'Producto Estado',
            'unit_of_measure' => 'UND',
            'unit_weight' => '1.0000',
        ]);
        $product = CompanyProduct::query()->create([
            'company_id' => $company->id,
            'master_product_id' => $masterProduct->id,
            'price' => '100.0000',
            'currency' => 'PEN',
        ]);

        $valuation = app(SaveValuation::class)->handle($user, [
            'company_id' => $company->id,
            'company_client_id' => $client->id,
            'exchange_rate' => '3.750000',
            'items' => [['company_product_id' => $product->id, 'quantity' => '1']],
        ]);
        $quotation = app(CreateQuotation::class)->handle($user, $valuation, [
            'quotation_number' => 'COT-CONC-1',
            'currency' => 'PEN',
            'payment_method' => 'Contado',
        ]);

        $changeStatus = app(ChangeQuotationStatus::class);
        $changeStatus->handle($user, $quotation, 'approved');

        try {
            $changeStatus->handle($user, $quotation, 'sent');
            $this->fail('No debe permitir cambiar una cotización ya aprobada.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }
    }
}
