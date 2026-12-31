<?php

namespace Tests\Feature;

use App\Actions\Quotations\ChangeQuotationStatus;
use App\Actions\Quotations\CreateQuotation;
use App\Actions\Valuations\SaveValuation;
use App\Exports\QuotationExport;
use App\Exports\ValuationExport;
use App\Filament\Pages\CommercialReports;
use App\Filament\Pages\Dashboard;
use App\Filament\Resources\Quotations\Pages\ListQuotations;
use App\Filament\Resources\Quotations\Pages\ViewQuotation;
use App\Filament\Resources\Valuations\Pages\CreateValuation;
use App\Filament\Resources\Valuations\Pages\ListValuations;
use App\Filament\Resources\Valuations\Pages\ViewValuation;
use App\Models\Area;
use App\Models\Company;
use App\Models\CompanyClient;
use App\Models\CompanyProduct;
use App\Models\MasterClient;
use App\Models\MasterProduct;
use App\Models\Quotation;
use App\Models\QuotationSetting;
use App\Models\User;
use App\Models\Valuation;
use App\Models\ValuationDraft;
use App\Services\Formats\StoreCompanyFormat;
use Database\Seeders\AccessControlSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class QuotationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_currency_specific_quotation_with_company_and_delivery_snapshots(): void
    {
        $this->seed(AccessControlSeeder::class);
        [$company, $client, $product, $user] = $this->commercialSetup();
        $company->update([
            'legal_name' => 'Emisor histórico',
            'tax_id' => '20123456789',
            'primary_color' => '#123456',
        ]);
        $valuation = $this->saveValuation($user, $company, $client, [$product]);

        $quotation = app(CreateQuotation::class)->handle($user, $valuation, [
            'quotation_number' => 'COT-001',
            'currency' => 'USD',
            'payment_method' => 'Transferencia',
            'validity_days' => 15,
            'payment_due_days' => 30,
            'delivery_term' => '5 días hábiles',
            'request_number' => 'REQ-22',
            'delivery_responsible' => 'Ana Pérez',
        ]);

        $this->assertSame('COT-001', $quotation->quotation_number);
        $this->assertSame('USD', $quotation->currency);
        $this->assertSame('Emisor histórico', $quotation->issuer_name);
        $this->assertSame('20123456789', $quotation->issuer_tax_id);
        $this->assertSame('#123456', $quotation->issuer_primary_color);
        $this->assertSame($valuation->client_delivery_address, $quotation->delivery_address);
        $this->assertSame('Transferencia', $quotation->payment_method);
        $this->assertSame(15, $quotation->validity_days);
        $this->assertDatabaseHas('quotations', [
            'id' => $quotation->id,
            'company_id' => $company->id,
            'valuation_id' => $valuation->id,
            'created_by' => $user->id,
        ]);
    }

    public function test_it_enforces_the_twenty_product_limit_and_company_scoped_create_permission(): void
    {
        $this->seed(AccessControlSeeder::class);
        [$company, $client, $product, $user] = $this->commercialSetup();
        $products = [$product];

        for ($index = 2; $index <= 21; $index++) {
            $masterProduct = MasterProduct::query()->create([
                'type' => 'product',
                'code' => 'P-'.$index,
                'description' => 'Producto '.$index,
                'unit_of_measure' => 'UND',
                'unit_weight' => '1.0000',
            ]);
            $products[] = CompanyProduct::query()->create([
                'company_id' => $company->id,
                'master_product_id' => $masterProduct->id,
                'price' => '118.0000',
                'currency' => 'PEN',
            ]);
        }

        $valuation = $this->saveValuation($user, $company, $client, $products);

        try {
            app(CreateQuotation::class)->handle($user, $valuation, [
                'quotation_number' => 'COT-021',
                'currency' => 'PEN',
                'payment_method' => 'Transferencia',
            ]);
            $this->fail('A quotation cannot contain more than twenty valuation lines.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('valuation', $exception->errors());
            $this->assertDatabaseCount('quotations', 0);
        }

        $otherCompany = $this->createCompany('Otra empresa');
        $readOnlyRole = Role::query()->create([
            'name' => 'lector_valorizaciones',
            'guard_name' => 'web',
            'area_id' => Area::query()->where('nombre', 'Cotización')->valueOrFail('id'),
        ]);
        $readOnlyRole->givePermissionTo(Permission::findByName('valuations.view', 'web'));
        $salesRole = Role::query()
            ->where('name', 'ventas')
            ->where('guard_name', 'web')
            ->firstOrFail();
        $readOnlyArea = Area::query()->where('nombre', 'Cotización')->firstOrFail();
        $salesArea = Area::query()->where('nombre', 'Compras')->firstOrFail();
        $salesRole->update(['area_id' => $salesArea->getKey()]);
        $readOnlyUser = User::factory()->create();

        $readOnlyUser->assignRole($readOnlyRole);
        $readOnlyUser->assignRole($salesRole);
        $readOnlyArea->companies()->syncWithoutDetaching([$company->getKey()]);
        $salesArea->companies()->syncWithoutDetaching([$otherCompany->getKey()]);

        try {
            app(CreateQuotation::class)->handle($readOnlyUser, $valuation, [
                'quotation_number' => 'COT-READONLY',
                'currency' => 'PEN',
                'payment_method' => 'Transferencia',
            ]);
            $this->fail('Create permission from another company must not grant quotation access.');
        } catch (AuthorizationException) {
            $this->assertDatabaseCount('quotations', 0);
        }
    }

    public function test_valuation_detail_distinguishes_unit_prices_and_totals_with_and_without_igv(): void
    {
        $this->seed(AccessControlSeeder::class);
        [$company, $client, $product, $user] = $this->commercialSetup();
        $valuation = $this->saveValuation($user, $company, $client, [$product]);

        $this->actingAs($user)->get('/cotizacion/valorizaciones/'.$valuation->id)
            ->assertOk()
            ->assertSeeTextInOrder([
                'P. unitario con IGV (S/)',
                'P. unitario sin IGV (S/)',
                'Total con IGV (S/)',
                'Total con IGV (USD)',
                '118.00', '100.00', '236.00', '62.93',
            ]);
    }

    public function test_pen_amounts_display_cents_without_rounding_stored_or_exported_values(): void
    {
        $this->seed(AccessControlSeeder::class);
        [$company, $client, $product, $user] = $this->commercialSetup();
        $product->update(['price' => '374.4970']);
        $valuation = $this->saveValuation($user, $company, $client, [$product]);
        $quotation = app(CreateQuotation::class)->handle($user, $valuation, [
            'quotation_number' => 'COT-PEN',
            'currency' => 'PEN',
            'payment_method' => 'Transferencia',
        ]);
        $this->assertSame('374.4970', $valuation->items->first()->unit_price_pen);
        $this->assertSame('748.9940', $valuation->total_pen);
        $this->actingAs($user);
        foreach (['valorizaciones/'.$valuation->id, 'cotizaciones/'.$quotation->id] as $path) {
            $this->get('/cotizacion/'.$path)->assertOk()
                ->assertSeeText('374.50')
                ->assertSeeText('748.99')
                ->assertDontSeeText('374.4970')
                ->assertDontSeeText('748.9940');
        }

        $file = tempnam(sys_get_temp_dir(), 'junova-pen');
        try {
            foreach ([[new ValuationExport($valuation), 'D11', 'B14'], [new QuotationExport($quotation), 'D22', 'B25']] as [$export, $unit, $total]) {
                file_put_contents($file, Excel::raw($export, 'Xlsx'));
                $sheet = (new Xlsx)->load($file)->getActiveSheet();
                $this->assertSame(374.497, $sheet->getCell($unit)->getValue());
                $this->assertSame('374.50', $sheet->getCell($unit)->getFormattedValue());
                $this->assertSame('748.99', $sheet->getCell($total)->getFormattedValue());
            }
        } finally {
            unlink($file);
        }
    }

    public function test_company_template_exports_saved_quotation_and_expands_product_rows(): void
    {
        Storage::fake('local');
        $this->seed(AccessControlSeeder::class);
        [$company, $client, $product, $user] = $this->commercialSetup();
        $master = $product->masterProduct->replicate();
        $master->code = '0002';
        $master->description = 'Segundo producto';
        $master->save();
        $second = $product->replicate();
        $second->master_product_id = $master->id;
        $second->save();
        $valuation = $this->saveValuation($user, $company, $client, [$product, $second]);
        $quotation = app(CreateQuotation::class)->handle($user, $valuation, [
            'quotation_number' => 'COT-FORMATO', 'currency' => 'PEN', 'payment_method' => 'Contado',
        ]);
        $company->update(['legal_name' => 'Nombre posterior']);
        $line = $valuation->items()->first();
        $line->update(['product_description' => '=1+2']);
        $book = new Spreadsheet;
        $book->getActiveSheet()->fromArray([
            ['{{numero}}', '{{fecha}}', '{{empresa}}', '{{ruc_empresa}}'],
            ['{{cliente}}', '{{ruc_cliente}}', '{{moneda}}'],
            ['{{item}}', '{{codigo}}', '{{descripcion}}', '{{unidad}}', '{{cantidad}}', '{{precio}}', '{{importe}}'],
            ['{{subtotal}}', '{{igv}}', '{{total}}'],
        ]);
        $file = tempnam(sys_get_temp_dir(), 'template');
        try {
            (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($file);
            app(StoreCompanyFormat::class)->save($company, 'quotation', $file, 'formato.xlsx', null);
            $response = $this->actingAs($user)->get(route('cotizacion.exports.quotations.excel', $quotation))
                ->assertDownload('cotizacion-COT-FORMATO.xlsx');
            $output = $response->baseResponse->getFile()->getPathname();
            $sheet = (new Xlsx)->load($output)->getActiveSheet();
            $this->assertSame('COT-FORMATO', $sheet->getCell('A1')->getValue());
            $this->assertSame('Empresa de prueba', $sheet->getCell('C1')->getValue());
            $this->assertSame('Destinatario de prueba', $sheet->getCell('A2')->getValue());
            $this->assertSame('s', $sheet->getCell('C3')->getDataType());
            $this->assertSame('0002', $sheet->getCell('B4')->getValue());
            $this->assertEquals((float) $line->unit_net_pen, $sheet->getCell('F3')->getValue());
            $this->assertEquals((float) $valuation->total_pen, $sheet->getCell('C5')->getValue());
        } finally {
            unlink($file);
            if (isset($output)) {
                @unlink($output);
            }
        }
    }

    public function test_authorized_users_can_download_documents_but_other_companies_receive_not_found(): void
    {
        $this->seed(AccessControlSeeder::class);
        [$company, $client, $product, $user] = $this->commercialSetup();
        $valuation = $this->saveValuation($user, $company, $client, [$product]);
        $quotation = app(CreateQuotation::class)->handle($user, $valuation, [
            'quotation_number' => 'COT-DOWNLOAD',
            'currency' => 'PEN',
            'payment_method' => 'Transferencia',
        ]);

        $this->actingAs($user)
            ->get(route('cotizacion.exports.quotations.pdf', $quotation))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($user)
            ->get(route('cotizacion.exports.quotations.excel', $quotation))
            ->assertDownload('cotizacion-COT-DOWNLOAD.xlsx');

        $this->actingAs($user)
            ->get(route('cotizacion.exports.valuations.excel', $valuation))
            ->assertDownload('valorizacion-'.$valuation->getKey().'.xlsx');

        $this->actingAs($user)
            ->get('/cotizacion/cotizaciones')
            ->assertOk();

        $this->actingAs($user)
            ->get('/cotizacion/cotizaciones/'.$quotation->getKey())
            ->assertOk();

        $this->actingAs($user)
            ->get('/cotizacion/cotizaciones/crear')
            ->assertNotFound();

        $otherUser = User::factory()->create();
        $this->actingAs($otherUser)
            ->get(route('cotizacion.exports.quotations.excel', $quotation))
            ->assertNotFound();
    }

    /**
     * @return array{Company, CompanyClient, CompanyProduct, User}
     */
    public function test_commercial_filters_combine_company_author_dates_and_currency(): void
    {
        $this->seed(AccessControlSeeder::class);
        [$company, $client, $product, $user] = $this->commercialSetup();
        $valuation = $this->saveValuation($user, $company, $client, [$product]);
        $quotation = app(CreateQuotation::class)->handle($user, $valuation, [
            'quotation_number' => 'COT-100',
            'currency' => 'USD',
            'payment_method' => 'Transferencia',
        ]);
        $this->actingAs($user);
        Filament::setCurrentPanel('cotizacion');

        Livewire::test(ListQuotations::class)
            ->call('loadTable')
            ->filterTable('company_id', $company->id)
            ->filterTable('created_by', $user->id)
            ->filterTable('currency', 'USD')
            ->assertCanSeeTableRecords([$quotation])
            ->filterTable('currency', 'PEN')
            ->assertCanNotSeeTableRecords([$quotation]);

        $day = $valuation->valued_at->toDateString();
        Livewire::test(ListValuations::class)
            ->call('loadTable')
            ->filterTable('period', ['from' => $day, 'until' => $day])
            ->assertCanSeeTableRecords([$valuation])
            ->filterTable('period', ['from' => null, 'until' => today()->subDay()->toDateString()])
            ->assertCanNotSeeTableRecords([$valuation]);
    }

    public function test_versions_duplicates_history_and_expiry(): void
    {
        $this->seed(AccessControlSeeder::class);
        [$company, $client, $product, $user] = $this->commercialSetup();
        $valuation = $this->saveValuation($user, $company, $client, [$product]);
        $this->actingAs($user);
        Filament::setCurrentPanel('cotizacion');
        $terms = ['quotation_number' => 'Q-51', 'currency' => 'PEN', 'payment_method' => 'Contado', 'validity_days' => 3];
        $quote = app(CreateQuotation::class)->handle($user, $valuation, $terms);
        $page = ViewQuotation::class;
        Livewire::test($page, ['record' => $quote->id])->assertActionVisible('changeStatus')
            ->callAction('changeStatus', data: ['status' => 'sent', 'note' => 'En persona'])->assertHasNoActionErrors();
        $this->assertSame('sent', $quote->refresh()->status);
        Livewire::test($page, ['record' => $quote->id])
            ->callAction('revise', data: ['payment_method' => 'Crédito'])->assertHasNoActionErrors();
        $second = $quote->series()->first();
        $this->assertSame('replaced', $quote->refresh()->status);
        $this->assertSame('Contado', $quote->payment_method);
        $this->assertSame('Q-51-V2', $second->quotation_number);
        $this->assertSame('Crédito', $second->payment_method);
        Livewire::test($page, ['record' => $second->id])->assertSeeText('Q-51')
            ->assertActionHidden('duplicate');
        $this->assertCount(3, $quote->events);
        $this->travel(4)->days();
        $this->assertSame('expired', $second->commercialStatus());
        $this->assertSame([], $second->transitions());
        Livewire::test(ListQuotations::class)->call('loadTable')->filterTable('status', 'expired')
            ->assertCanSeeTableRecords([$second])->assertCanNotSeeTableRecords([$quote]);
    }

    public function test_backdated_documents_and_any_new_quotation_restart_the_block_at_registration(): void
    {
        $this->seed(AccessControlSeeder::class);
        [$company, $client, $product, $user] = $this->commercialSetup();
        $this->freezeTime();
        $data = [
            'company_id' => $company->id,
            'company_client_id' => $client->id,
            'exchange_rate' => '3.494',
            'valued_at' => today()->subDays(30)->toDateString(),
            'items' => [['company_product_id' => $product->id, 'quantity' => 1]],
        ];
        $save = app(SaveValuation::class);
        $first = $save->handle($user, $data);
        $this->assertSame($data['valued_at'], $first->valued_at->toDateString());
        $this->assertTrue($first->created_at->isToday());
        try {
            $save->handle($user, $data);
            $this->fail('Una fecha anterior no debe evitar el bloqueo.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('items.0.company_product_id', $error->errors());
        }
        $this->travel(11)->days();
        $second = $save->handle($user, $data);
        $this->travel(9)->days();
        $terms = [
            'issued_at' => today()->subDays(5)->toDateString(),
            'currency' => 'PEN', 'payment_method' => 'Contado', 'validity_days' => 15,
        ];
        $creator = app(CreateQuotation::class);
        $quote = $creator->handle($user, $first, ['quotation_number' => 'COT-1'] + $terms);
        $this->assertSame('draft', $quote->status);
        $this->assertSame($terms['issued_at'], $quote->issued_at->toDateString());
        $this->assertTrue($quote->expires_on->isSameDay(today()->addDays(10)));
        $this->travel(8)->days();
        $creator->handle($user, $first, ['quotation_number' => 'COT-2'] + $terms, $quote);
        $this->travel(3)->days();
        try {
            $save->handle($user, $data);
            $this->fail('La segunda cotización debe reiniciar el plazo.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('items.0.company_product_id', $error->errors());
        }
        $data['items'][0] += ['force_unlock' => true, 'unlock_reason' => 'Nueva solicitud del cliente'];
        $saved = $save->handle($user, $data);
        $this->assertDatabaseHas('product_unlocks', [
            'previous_valuation_id' => $first->id,
            'valuation_id' => $saved->id,
            'unlocked_at' => now()->toDateTimeString(),
        ]);
    }

    public static function commercialMidnights(): array
    {
        return [
            'Lima antes del cambio de año' => ['America/Lima', '2027-01-01 04:59:59', '2026-12-31 23:59:59'],
            'UTC en el mismo instante' => ['UTC', '2027-01-01 04:59:59', '2027-01-01 04:59:59'],
            'medianoche en Lima' => ['America/Lima', '2027-01-01 05:00:00', '2027-01-01 00:00:00'],
        ];
    }

    #[DataProvider('commercialMidnights')]
    public function test_documents_default_to_the_local_registration_time(string $zone, string $utc, string $local): void
    {
        $this->useCommercialTimezone($zone);
        $this->travelTo(Carbon::parse($utc, 'UTC'));
        $this->seed(AccessControlSeeder::class);
        [$company, $client, $product, $user] = $this->commercialSetup();
        $valuation = $this->saveValuation($user, $company, $client, [$product]);
        $quote = app(CreateQuotation::class)->handle($user, $valuation, [
            'quotation_number' => 'COT-TZ', 'currency' => 'PEN', 'payment_method' => 'Contado',
        ]);

        $valuation->refresh();
        $quote->refresh();
        foreach ([$valuation->created_at, $valuation->valued_at, $quote->created_at, $quote->issued_at] as $timestamp) {
            $this->assertSame($local, $timestamp->toDateTimeString());
            $this->assertSame($utc, $timestamp->copy()->utc()->toDateTimeString());
        }
    }

    public function test_quotation_and_status_filters_expire_together_after_leap_day_in_lima(): void
    {
        $this->useCommercialTimezone('America/Lima');
        $this->travelTo(Carbon::parse('2028-02-28 12:30:00', 'America/Lima'));
        $this->seed(AccessControlSeeder::class);
        [$company, $client, $product, $user] = $this->commercialSetup();
        $valuation = $this->saveValuation($user, $company, $client, [$product]);
        $quote = app(CreateQuotation::class)->handle($user, $valuation, [
            'quotation_number' => 'COT-LEAP', 'currency' => 'PEN', 'payment_method' => 'Contado', 'validity_days' => 1,
        ]);
        $this->assertSame('2028-02-29', $quote->refresh()->expires_on->toDateString());

        $this->actingAs($user);
        Filament::setCurrentPanel('cotizacion');
        $checkReport = function (string $status): void {
            Livewire::withQueryParams(['tab' => 'actividad'])->test(CommercialReports::class)
                ->assertOk()
                ->assertViewHas('statusBreakdown', fn (array $rows) => $rows[$status]['count'] === 1
                    && array_sum(array_column($rows, 'count')) === 1);
        };

        $this->travelTo(Carbon::parse('2028-03-01 04:59:59', 'UTC'));
        $checkReport('draft');
        $this->assertSame('draft', $quote->commercialStatus());
        $this->assertTrue(Quotation::withStatus('draft')->whereKey($quote)->exists());
        $this->assertFalse(Quotation::withStatus('expired')->whereKey($quote)->exists());

        $this->travel(1)->second();
        $this->assertSame('expired', $quote->commercialStatus());
        $this->assertFalse(Quotation::withStatus('draft')->whereKey($quote)->exists());
        $this->assertTrue(Quotation::withStatus('expired')->whereKey($quote)->exists());
        $checkReport('expired');
    }

    public function test_backdated_draft_blocks_until_the_exact_local_registration_time_across_new_year(): void
    {
        $this->useCommercialTimezone('America/Lima');
        $this->travelTo(Carbon::parse('2026-12-30 09:00:00', 'America/Lima'));
        $this->seed(AccessControlSeeder::class);
        [$company, $client, $product, $user] = $this->commercialSetup();
        $company->update(['product_block_days' => 2]);
        $valuation = $this->saveValuation($user, $company, $client, [$product]);

        $this->travelTo(Carbon::parse('2027-01-01 03:15:20', 'UTC'));
        $quote = app(CreateQuotation::class)->handle($user, $valuation, [
            'quotation_number' => 'COT-BLOCK', 'currency' => 'PEN', 'payment_method' => 'Contado',
            'issued_at' => '2026-12-20',
        ]);
        $this->assertSame('2026-12-20', $quote->issued_at->toDateString());
        $this->assertSame('2026-12-31 22:15:20', $quote->created_at->toDateTimeString());

        $this->travelTo(Carbon::parse('2027-01-03 03:15:19', 'UTC'));
        try {
            $this->saveValuation($user, $company, $client, [$product]);
            $this->fail('El producto debe seguir bloqueado un segundo antes del vencimiento.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('items.0.company_product_id', $error->errors());
        }

        $this->travel(1)->second();
        $next = $this->saveValuation($user, $company, $client, [$product]);
        $this->assertSame('2027-01-02 22:15:20', $next->created_at->toDateTimeString());
        $this->assertDatabaseCount('product_unlocks', 0);
    }

    public function test_future_commercial_dates_are_rejected_on_the_server(): void
    {
        $this->useCommercialTimezone('America/Lima');
        $this->travelTo(Carbon::parse('2027-01-01 04:59:59', 'UTC'));
        $this->seed(AccessControlSeeder::class);
        [$company, $client, $product, $user] = $this->commercialSetup();
        $future = '2027-01-01';
        try {
            app(SaveValuation::class)->handle($user, [
                'company_id' => $company->id, 'company_client_id' => $client->id,
                'exchange_rate' => '3.494', 'valued_at' => $future,
                'items' => [['company_product_id' => $product->id, 'quantity' => 1]],
            ]);
            $this->fail('Se aceptó una valorización futura.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('valued_at', $error->errors());
        }
        $valuation = $this->saveValuation($user, $company, $client, [$product]);
        try {
            app(CreateQuotation::class)->handle($user, $valuation, [
                'quotation_number' => 'FUTURA', 'currency' => 'PEN',
                'payment_method' => 'Contado', 'issued_at' => $future,
            ]);
            $this->fail('Se aceptó una cotización futura.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('issued_at', $error->errors());
        }
        $this->assertDatabaseCount('quotations', 0);

        $this->travel(1)->second();
        $quote = app(CreateQuotation::class)->handle($user, $valuation, [
            'quotation_number' => 'FUTURA', 'currency' => 'PEN',
            'payment_method' => 'Contado', 'issued_at' => $future,
        ]);
        $this->assertSame('2027-01-01 00:00:00', $quote->issued_at->toDateTimeString());
    }

    private function useCommercialTimezone(string $zone): void
    {
        $original = date_default_timezone_get();
        $this->beforeApplicationDestroyed(static fn () => date_default_timezone_set($original));
        config(['app.timezone' => $zone]);
        date_default_timezone_set($zone);
    }

    public function test_drafts_are_private_recoverable_and_cleared_on_save(): void
    {
        $this->seed(AccessControlSeeder::class);
        [$company, $client, $product, $user] = $this->commercialSetup();
        $product->masterProduct->update(['rubro' => 'ferreteria', 'product_category' => 'GENERAL']);
        QuotationSetting::current()->update(['exchange_rate' => '3.750000']);
        $this->actingAs($user);
        Filament::setCurrentPanel('cotizacion');
        $page = CreateValuation::class;
        $form = Livewire::test($page)
            ->set('data.company_id', $company->id)
            ->set('data.valued_at', today()->subDay()->toDateString())
            ->set('data.company_client_id', $client->id)
            ->set('data.items', [[
                'rubro' => 'ferreteria', 'product_category' => 'GENERAL',
                'company_product_id' => $product->id, 'quantity' => '2', 'spare_parts' => [],
            ]]);
        $draft = ValuationDraft::sole();
        $this->assertSame($draft->id, $form->get('draftId'));
        $this->assertSame('2', $draft->payload['items'][0]['quantity']);
        $this->assertDatabaseCount('valuations', 0);
        $other = User::factory()->create();
        $other->assignRole('super_admin');
        $this->actingAs($other);
        $this->get('/cotizacion/valorizaciones/crear?borrador='.$draft->id)->assertNotFound();
        $this->actingAs($user);
        Livewire::test(ListValuations::class)->assertActionVisible('drafts');
        $resumed = Livewire::withQueryParams(['borrador' => $draft->id])->test($page)
            ->assertSet('data.valued_at', today()->subDay()->toDateString())
            ->assertSet('data.company_client_id', $client->id);
        $resumed->call('create')->assertHasNoFormErrors();
        $this->assertDatabaseCount('valuation_drafts', 0);
        $saved = Valuation::sole();
        $form->set('data.items.0.quantity', '5')->assertSet('conflict', true);
        Livewire::withQueryParams(['duplicar' => $saved->id])->test($page)
            ->assertSet('data.valued_at', today()->toDateString())
            ->assertSet('data.company_id', $company->id)
            ->callAction('saveDraft')->assertHasNoActionErrors();
        $this->assertDatabaseCount('valuation_drafts', 1);
    }

    public function test_status_permissions_rejection_reason_and_closed_approval(): void
    {
        $this->seed(AccessControlSeeder::class);
        [$company, $client, $product, $user] = $this->commercialSetup();
        $valuation = $this->saveValuation($user, $company, $client, [$product]);
        $terms = ['quotation_number' => 'Q-90', 'currency' => 'PEN', 'payment_method' => 'Contado'];
        $quote = app(CreateQuotation::class)->handle($user, $valuation, $terms);
        $change = app(ChangeQuotationStatus::class);
        $role = Role::create(['name' => 'lector_comercial_prueba', 'guard_name' => 'web', 'area_id' => $user->roles()->first()->area_id]);
        $role->givePermissionTo(['valuations.view', 'valuations.view_team']);
        $reader = User::factory()->create();
        $reader->assignRole($role);
        $this->assertTrue($reader->can('view', $quote));
        try {
            $change->handle($reader, $quote, 'approved');
            $this->fail('A reader cannot approve a quotation.');
        } catch (AuthorizationException) {
            $this->assertSame('draft', $quote->refresh()->status);
        }
        try {
            $change->handle($user, $quote, 'rejected');
            $this->fail('A rejection must have a reason.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('note', $error->errors());
        }
        $change->handle($user, $quote, 'sent');
        $change->handle($user, $quote, 'negotiating');
        $change->handle($user, $quote, 'approved');
        $this->assertSame([], $quote->refresh()->transitions());
        $this->expectException(ValidationException::class);
        app(CreateQuotation::class)->handle($user, $valuation, ['quotation_number' => 'Q-91'] + $terms, $quote);
    }

    public function test_valuation_cannot_have_duplicate_independent_quotations(): void
    {
        $this->seed(AccessControlSeeder::class);
        [$company, $client, $product, $user] = $this->commercialSetup();
        $valuation = $this->saveValuation($user, $company, $client, [$product]);
        $terms = ['currency' => 'PEN', 'payment_method' => 'Contado'];

        app(CreateQuotation::class)->handle($user, $valuation, ['quotation_number' => 'Q-UNICA-1'] + $terms);

        try {
            app(CreateQuotation::class)->handle($user, $valuation, ['quotation_number' => 'Q-UNICA-2'] + $terms);
            $this->fail('Se permitió crear una segunda cotización independiente para la misma valorización.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('valuation', $exception->errors());
        }

        $this->actingAs($user);
        Filament::setCurrentPanel('cotizacion');
        Livewire::test(ViewValuation::class, ['record' => $valuation->id])
            ->assertActionHidden('createQuotation');
    }

    public function test_commercial_query_budget(): void
    {
        $this->seed(AccessControlSeeder::class);
        [$company, $client, $product, $user] = $this->commercialSetup();
        $product->masterProduct->update(['rubro' => 'ferreteria', 'product_category' => 'GENERAL']);
        QuotationSetting::current()->update(['exchange_rate' => '3.750000']);
        $this->actingAs($user);
        Filament::setCurrentPanel('cotizacion');
        $items = [];
        foreach (range(1, 10) as $number) {
            $master = $product->masterProduct->replicate();
            $master->code = 'REF-'.$number;
            $master->description = 'Artículo '.$number;
            $master->save();
            $entry = $product->replicate();
            $entry->master_product_id = $master->id;
            $entry->save();
            $items[] = ['rubro' => 'ferreteria', 'product_category' => 'GENERAL', 'company_product_id' => $entry->id, 'quantity' => '2', 'spare_parts' => []];
        }
        $this->withoutExceptionHandling();
        $page = Livewire::test(CreateValuation::class)->set('data.company_id', $company->id)->set('data.company_client_id', $client->id);
        $db = DB::connection();
        foreach (['dashboard' => 24, 'form' => 35, 'resumen' => 15, 'actividad' => 12, 'desbloqueos' => 17] as $task => $budget) {
            $db->flushQueryLog();
            $db->enableQueryLog();
            try {
                if ($task === 'dashboard') {
                    Livewire::test(Dashboard::class)->assertOk()->assertViewHas('valuationCount', 0);
                } elseif ($task === 'form') {
                    $page->set('data.items', $items)->assertOk()->assertCount('data.items', 10);
                } else {
                    Livewire::withQueryParams(['tab' => $task])->test(CommercialReports::class)
                        ->assertOk()->assertViewHas('activeTab', $task);
                }
                $this->assertLessThanOrEqual($budget, count($db->getQueryLog()), $task);
            } finally {
                $db->disableQueryLog();
                $db->flushQueryLog();
            }
        }
    }

    private function commercialSetup(): array
    {
        $company = $this->createCompany('Empresa de prueba');
        $masterClient = MasterClient::query()->create([
            'legal_name' => 'Destinatario de prueba',
            'tax_id' => '20987654321',
            'fiscal_address' => 'Av. Comercio 100',
        ]);
        $client = CompanyClient::query()->create([
            'company_id' => $company->id,
            'master_client_id' => $masterClient->id,
            'delivery_address' => 'Almacén central',
        ]);
        $masterProduct = MasterProduct::query()->create([
            'type' => 'product',
            'code' => 'PRODUCT-01',
            'description' => 'Producto de prueba',
            'unit_of_measure' => 'UND',
            'unit_weight' => '1.2500',
        ]);
        $product = CompanyProduct::query()->create([
            'company_id' => $company->id,
            'master_product_id' => $masterProduct->id,
            'price' => '118.0000',
            'currency' => 'PEN',
        ]);
        $user = User::factory()->create();

        $role = Role::query()
            ->where('name', 'ventas')
            ->where('guard_name', 'web')
            ->firstOrFail();
        $area = Area::query()->where('nombre', 'Cotización')->firstOrFail();
        $role->update(['area_id' => $area->getKey()]);
        $user->assignRole($role);
        $area->companies()->attach($company);

        return [$company, $client, $product, $user];
    }

    private function createCompany(string $name): Company
    {
        return Company::query()->create(['legal_name' => $name]);
    }

    /**
     * @param  array<int, CompanyProduct>  $products
     */
    private function saveValuation(User $user, Company $company, CompanyClient $client, array $products): Valuation
    {
        return app(SaveValuation::class)->handle($user, [
            'company_id' => $company->id,
            'company_client_id' => $client->id,
            'exchange_rate' => '3.750000',
            'items' => collect($products)->map(fn (CompanyProduct $product): array => [
                'company_product_id' => $product->id,
                'quantity' => '2.0000',
            ])->all(),
        ]);
    }
}
