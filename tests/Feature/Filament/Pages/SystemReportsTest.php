<?php

namespace Tests\Feature\Filament\Pages;

use App\Exports\SystemReportExport;
use App\Filament\Pages\SystemReports;
use App\Models\Area;
use App\Models\Company;
use App\Models\CompanyClient;
use App\Models\CompanyProduct;
use App\Models\MasterClient;
use App\Models\MasterProduct;
use App\Models\Role;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Database\Seeders\AccessControlSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class SystemReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_open_system_reports_from_the_administration_navigation(): void
    {
        $this->signInAsSuperAdmin();

        $this->get('/administracion/reportes')
            ->assertOk()
            ->assertSeeText('Reportes')
            ->assertSee('href="'.SystemReports::getUrl().'"', false)
            ->assertSee('fi-sidebar-item fi-active', false)
            ->assertSeeText('Criterios del reporte')
            ->assertSeeText('Empresas')
            ->assertSeeText('Exportar Excel')
            ->assertSeeText('Exportar PDF');
    }

    public function test_only_super_admin_can_view_or_export_system_reports(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('catalog_manager');
        $this->actingAs($user);
        Filament::setCurrentPanel('administracion');

        $this->get('/administracion/reportes')->assertForbidden();

        Livewire::test(SystemReports::class)
            ->call('exportExcel')
            ->assertStatus(404);

        Livewire::test(SystemReports::class)
            ->call('exportPdf')
            ->assertStatus(404);
    }

    public function test_assignment_filters_include_the_selected_minute_and_exclude_other_companies(): void
    {
        $admin = $this->signInAsSuperAdmin();
        $firstCompany = Company::query()->create(['legal_name' => 'Empresa Lima']);
        $secondCompany = Company::query()->create(['legal_name' => 'Empresa Cusco']);

        $matchingAssignment = $this->createProductAssignment(
            $firstCompany,
            'LIM-001',
            'Casco de seguridad',
            '2026-03-04 10:15:45',
        );
        $this->createProductAssignment(
            $firstCompany,
            'LIM-002',
            'Casco de seguridad adicional',
            '2026-03-04 10:16:00',
        );
        $this->createProductAssignment(
            $secondCompany,
            'CUS-001',
            'Casco de seguridad',
            '2026-03-04 10:15:45',
        );

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(SystemReports::class)
            ->set('reportType', 'company_products')
            ->set('companyId', (string) $firstCompany->getKey())
            ->set('status', 'active')
            ->set('dateFrom', '2026-03-04T10:15')
            ->set('dateTo', '2026-03-04T10:15')
            ->set('search', 'Casco')
            ->assertSeeText('1 registro de Productos asignados')
            ->assertSeeText('Empresa Lima')
            ->assertSeeText('LIM-001')
            ->assertDontSeeText('LIM-002')
            ->assertDontSeeText('CUS-001');

        $this->assertSame('2026-03-04 10:15:45', $matchingAssignment->fresh()->created_at->format('Y-m-d H:i:s'));
    }

    public function test_excel_export_contains_the_filtered_query_and_readable_headings(): void
    {
        $this->travelTo(Carbon::parse('2026-03-04 11:00:00'));
        $this->signInAsSuperAdmin();
        $product = MasterProduct::query()->create([
            'type' => 'product',
            'code' => 'REP-001',
            'rubro' => 'ferreteria',
            'description' => 'Silla ergonómica',
            'is_active' => true,
        ]);
        MasterProduct::query()->create([
            'type' => 'spare_part',
            'code' => 'REP-002',
            'rubro' => 'ferreteria',
            'description' => 'Repuesto inactivo',
            'is_active' => false,
        ]);
        Excel::fake();

        Livewire::test(SystemReports::class)
            ->set('reportType', 'products')
            ->set('status', 'active')
            ->set('search', 'REP-001')
            ->call('exportExcel');

        Excel::assertDownloaded(
            'reporte-products-20260304-110000.xlsx',
            fn (SystemReportExport $export): bool => $export->query()->pluck('id')->all() === [$product->getKey()]
                && $export->headings() === ['Tipo', 'Código', 'Descripción', 'Rubro', 'Estado', 'Registrado el'],
        );
    }

    public function test_client_reports_filter_master_clients_and_company_links_separately(): void
    {
        $this->signInAsSuperAdmin();
        $firstCompany = Company::query()->create(['legal_name' => 'Empresa Lima']);
        $secondCompany = Company::query()->create(['legal_name' => 'Empresa Cusco']);
        $inactiveClient = MasterClient::query()->create([
            'legal_name' => 'Cliente de baja',
            'tax_id' => '20111111111',
            'status' => MasterClient::STATUS_INACTIVE,
        ]);
        $activeClient = MasterClient::query()->create([
            'legal_name' => 'Cliente activo',
            'tax_id' => '20222222222',
            'status' => MasterClient::STATUS_ACTIVE,
        ]);
        CompanyClient::query()->create([
            'company_id' => $firstCompany->getKey(),
            'master_client_id' => $inactiveClient->getKey(),
            'status' => CompanyClient::STATUS_REVIEW,
        ]);
        CompanyClient::query()->create([
            'company_id' => $secondCompany->getKey(),
            'master_client_id' => $activeClient->getKey(),
            'status' => CompanyClient::STATUS_REVIEW,
        ]);

        Livewire::test(SystemReports::class)
            ->set('reportType', 'clients')
            ->set('status', MasterClient::STATUS_INACTIVE)
            ->assertSeeText('Cliente de baja')
            ->assertDontSeeText('Cliente activo');

        Livewire::test(SystemReports::class)
            ->set('reportType', 'company_clients')
            ->set('companyId', (string) $firstCompany->getKey())
            ->set('status', CompanyClient::STATUS_REVIEW)
            ->assertSeeText('Empresa Lima')
            ->assertSeeText('Cliente de baja')
            ->assertDontSee('>Empresa Cusco</th>', false)
            ->assertDontSeeText('Cliente activo');
    }

    public function test_excel_export_downloads_a_real_workbook(): void
    {
        $this->travelTo(Carbon::parse('2026-03-04 11:00:00'));
        $this->signInAsSuperAdmin();
        Company::query()->create([
            'legal_name' => 'Empresa de prueba',
            'tax_id' => '20123456789',
        ]);

        Livewire::test(SystemReports::class)
            ->call('exportExcel')
            ->assertFileDownloaded('reporte-companies-20260304-110000.xlsx');
    }

    public function test_complete_excel_keeps_title_headers_and_data_in_distinct_rows(): void
    {
        $this->signInAsSuperAdmin();
        $company = Company::query()->create([
            'legal_name' => 'EMPRESA EXCEL COMPLETO S.A.C.',
            'tax_id' => '20123456789',
            'fiscal_address' => 'AV. EXCEL 123',
        ]);
        $export = new SystemReportExport(
            'companies',
            Company::query()->whereKey($company->getKey()),
            [],
            true,
        );
        Excel::store($export, 'complete-company-layout.xlsx', 'local');

        $sheet = IOFactory::load(storage_path('app/private/complete-company-layout.xlsx'))
            ->getSheetByName('Empresas');

        $this->assertNull($sheet->getCell('B1')->getValue());
        $this->assertSame('JUNOVA · JUSE', $sheet->getCell('C1')->getValue());
        $this->assertSame('ID', $sheet->getCell('A7')->getValue());
        $this->assertSame('Razón social', $sheet->getCell('C7')->getValue());
        $this->assertSame((string) $company->getKey(), (string) $sheet->getCell('A8')->getValue());
        $this->assertSame($company->legal_name, $sheet->getCell('C8')->getValue());

        Storage::disk('local')->delete('complete-company-layout.xlsx');
    }

    public function test_complete_pdf_uses_a4_landscape_and_complete_values(): void
    {
        $this->signInAsSuperAdmin();
        $company = Company::query()->create([
            'legal_name' => 'EMPRESA PDF COMPLETO S.A.C.',
            'tax_id' => '20123456789',
            'fiscal_address' => 'AV. PDF 123',
        ]);
        $query = Company::query()->whereKey($company->getKey());
        $export = new SystemReportExport('companies', $query, [], true);
        $rows = $query->get()->map(fn (Company $record): array => $export->pdfValues($record))->all();
        $pdf = Pdf::loadView('exports.system-report-pdf', [
            'reportTitle' => 'Empresas',
            'generatedAt' => now()->format('d/m/Y H:i'),
            'filterSummary' => [],
            'columns' => SystemReportExport::pdfColumnHeadings('companies', true),
            'rows' => $rows,
            'resultCount' => count($rows),
            'companyName' => $company->legal_name,
            'systemLogo' => 'file:///'.ltrim(str_replace('\\', '/', public_path('images/junova-mark-light.svg')), '/'),
            'completeData' => true,
            'reportType' => 'companies',
        ])
            ->setPaper('a4', 'portrait');

        $this->assertMatchesRegularExpression(
            '/\/MediaBox \[0\.000 0\.000 595\.280 841\.890\]/',
            $pdf->output(),
        );
        $this->assertCount(43, $rows[0]);
    }

    public function test_complete_company_export_contains_all_selected_company_fields(): void
    {
        $this->travelTo(Carbon::parse('2026-03-04 11:00:00'));
        $this->signInAsSuperAdmin();
        [$firstCompany, $secondCompany] = $this->createDetailedCompanyRecords();
        Excel::fake();

        Livewire::test(SystemReports::class)
            ->set('reportType', 'companies')
            ->set('completeData', true)
            ->set('companyIds', [
                (string) $firstCompany->getKey(),
                (string) $secondCompany->getKey(),
            ])
            ->assertSeeText('Exportar datos completos')
            ->assertSeeText('Empresa Lima')
            ->assertSeeText('Empresa Cusco')
            ->assertSee('data-complete-preview', false)
            ->assertDontSee('data-summary-preview', false)
            ->call('exportExcel');

        Excel::assertDownloaded(
            'reporte-companies-20260304-110000.xlsx',
            fn (SystemReportExport $export): bool => $export->query()->pluck('id')->sort()->values()->all()
                === [$firstCompany->getKey(), $secondCompany->getKey()]
                && $export->headings()[2] === 'Razón social'
                && count($export->headings()) === 43
                && count($export->displayValues($firstCompany)) === 43
                && str_contains($export->displayValues($firstCompany)[29], 'REPRESENTANTE PRUEBA')
                && ! str_contains($export->displayValues($firstCompany)[29], '[{'),
        );
    }

    public function test_complete_data_toggle_exports_full_fields_for_every_report_type(): void
    {
        $this->travelTo(Carbon::parse('2026-03-04 11:00:00'));
        $this->signInAsSuperAdmin();
        [$firstCompany] = $this->createDetailedCompanyRecords();
        Excel::fake();

        foreach ([
            'clients',
            'products',
            'company_products',
            'company_clients',
            'employees',
            'areas',
        ] as $reportType) {
            Livewire::test(SystemReports::class)
                ->set('reportType', $reportType)
                ->set('completeData', true)
                ->set('companyId', (string) $firstCompany->getKey())
                ->call('exportExcel');

            Excel::assertDownloaded(
                "reporte-{$reportType}-20260304-110000.xlsx",
                function (SystemReportExport $export) use ($reportType): bool {
                    $headings = $export->headings();
                    $row = $export->query()->first();
                    $values = $export->displayValues($row);

                    return $headings === SystemReportExport::columnHeadings($reportType, true)
                        && count($headings) === count($values)
                        && ($reportType !== 'employees' || $headings[7] === 'Áreas y empresas')
                        && ($reportType !== 'employees'
                            || (str_contains($values[7], 'Empresa Lima')
                                && str_contains($values[7], 'Ventas')
                                && ! str_contains($values[7], '[{')))
                        && ($reportType !== 'areas'
                            || (str_contains($values[3], 'Empresa Lima')
                                && ! str_contains($values[3], '[{')));
                },
            );
        }
    }

    public function test_detailed_company_excel_and_pdf_download_real_files(): void
    {
        $this->travelTo(Carbon::parse('2026-03-04 11:00:00'));
        $this->signInAsSuperAdmin();
        [$firstCompany] = $this->createDetailedCompanyRecords();

        Livewire::test(SystemReports::class)
            ->set('reportType', 'companies')
            ->set('completeData', true)
            ->set('companyIds', [(string) $firstCompany->getKey()])
            ->call('exportExcel')
            ->assertFileDownloaded('reporte-companies-20260304-110000.xlsx');

        Livewire::test(SystemReports::class)
            ->set('reportType', 'companies')
            ->set('completeData', true)
            ->set('companyIds', [(string) $firstCompany->getKey()])
            ->call('exportPdf')
            ->assertFileDownloaded('reporte-companies-20260304-110000.pdf');
    }

    public function test_complete_pdf_handles_a_company_with_many_products(): void
    {
        $this->travelTo(Carbon::parse('2026-03-04 11:00:00'));
        $this->signInAsSuperAdmin();
        $company = Company::query()->create([
            'legal_name' => 'Empresa con catálogo extenso',
            'tax_id' => '20123456789',
        ]);
        $timestamp = now();
        $masterProducts = [];

        foreach (range(1, 800) as $number) {
            $masterProducts[] = [
                'type' => 'product',
                'code' => sprintf('PRO-%04d', $number),
                'rubro' => 'ferreteria',
                'description' => 'Producto '.$number,
                'is_active' => true,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];
        }

        DB::table('master_products')->insert($masterProducts);
        $productIds = DB::table('master_products')
            ->whereIn('code', array_column($masterProducts, 'code'))
            ->pluck('id', 'code');
        $companyProducts = [];

        foreach ($masterProducts as $product) {
            $companyProducts[] = [
                'company_id' => $company->getKey(),
                'master_product_id' => $productIds[$product['code']],
                'company_code' => $product['code'],
                'price' => 10,
                'currency' => 'PEN',
                'is_active' => true,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];
        }

        DB::table('company_products')->insert($companyProducts);

        Livewire::test(SystemReports::class)
            ->set('reportType', 'products')
            ->set('completeData', true)
            ->set('companyId', (string) $company->getKey())
            ->call('exportPdf')
            ->assertHasErrors('reportType')
            ->call('exportPdf', 2)
            ->assertFileDownloaded('reporte-products-parte-2-20260304-110000.pdf');
    }

    public function test_pdf_export_downloads_a_report_even_when_there_are_no_records(): void
    {
        $this->travelTo(Carbon::parse('2026-03-04 11:00:00'));
        $this->signInAsSuperAdmin();

        Livewire::test(SystemReports::class)
            ->call('exportPdf')
            ->assertFileDownloaded('reporte-companies-20260304-110000.pdf');
    }

    public function test_pdf_export_generates_a_compact_report_with_matching_data(): void
    {
        $this->travelTo(Carbon::parse('2026-03-04 11:00:00'));
        $this->signInAsSuperAdmin();
        $product = MasterProduct::query()->create([
            'type' => 'product',
            'code' => 'REP-001',
            'rubro' => 'ferreteria',
            'description' => 'Silla ergonómica',
            'is_active' => true,
        ]);
        $export = new SystemReportExport('products', MasterProduct::query(), []);

        $this->assertSame(
            ['Tipo', 'Código', 'Descripción', 'Estado', 'Registrado el'],
            SystemReportExport::pdfColumnHeadings('products'),
        );
        $this->assertSame(
            ['Producto', 'REP-001', 'Silla ergonómica', 'Activo', '04/03/2026 11:00'],
            $export->pdfValues($product),
        );

        Livewire::test(SystemReports::class)
            ->set('reportType', 'products')
            ->call('exportPdf')
            ->assertFileDownloaded('reporte-products-20260304-110000.pdf');
    }

    public function test_large_pdf_exports_are_blocked_with_guidance_to_filter_or_use_excel(): void
    {
        $this->signInAsSuperAdmin();
        $timestamp = now();
        $companies = [];

        foreach (range(1, 501) as $number) {
            $companies[] = [
                'legal_name' => "Empresa {$number}",
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];
        }

        DB::table('companies')->insert($companies);

        Livewire::test(SystemReports::class)
            ->assertSeeText('El PDF admite hasta 500 registros.')
            ->call('exportPdf')
            ->assertHasErrors(['reportType']);
    }

    public function test_invalid_date_ranges_are_rejected_before_export(): void
    {
        $this->signInAsSuperAdmin();

        Livewire::test(SystemReports::class)
            ->set('dateFrom', '2026-03-05T10:00')
            ->set('dateTo', '2026-03-04T10:00')
            ->call('exportPdf')
            ->assertHasErrors(['dateTo']);
    }

    public function test_excel_export_protects_text_cells_from_formula_injection(): void
    {
        $company = new Company;
        $company->forceFill([
            'legal_name' => '=HYPERLINK("https://example.test")',
            'tax_id' => '+SUM(1,1)',
            'is_active' => true,
        ]);
        $export = new SystemReportExport('companies', Company::query(), []);

        $this->assertSame(
            ["'=HYPERLINK(\"https://example.test\")", "'+SUM(1,1)", 'Activa', '—'],
            $export->map($company),
        );
    }

    public function test_product_reports_only_round_soles_for_display(): void
    {
        $company = Company::query()->create(['legal_name' => 'Empresa de prueba']);
        $assignment = $this->createProductAssignment($company, 'PEN-01', 'Producto', '2026-03-04');
        $assignment->update(['price' => '374.4970']);
        $assignment->masterProduct->update(['price_pen' => '1250.5000', 'unit_weight' => '0.1234']);

        $summary = new SystemReportExport('company_products', CompanyProduct::query(), []);
        $this->assertSame('374.50', $summary->displayValues($assignment)[4]);
        $this->assertSame('374.50', $summary->pdfValues($assignment)[2]);
        $this->assertSame(374.497, $summary->map($assignment)[4]);

        $full = new SystemReportExport('company_products', CompanyProduct::query(), [], true);
        $this->assertSame('374.50', $full->pdfValues($assignment)[3]);
        $this->assertSame('1,250.50', $full->displayValues($assignment)[14]);
        $this->assertSame('0.1234', $full->displayValues($assignment)[18]);
        $this->assertSame(1250.5, $full->map($assignment)[14]);

        $assignment->update(['price' => 0]);
        $file = tempnam(sys_get_temp_dir(), 'junova-report-');
        try {
            file_put_contents($file, Excel::raw($full, 'Xlsx'));
            $sheet = IOFactory::load($file)->getActiveSheet();
            $this->assertSame('0.00', $sheet->getCell('D8')->getFormattedValue());
            $this->assertSame('1,250.50', $sheet->getCell('O8')->getFormattedValue());
        } finally {
            unlink($file);
        }
    }

    private function signInAsSuperAdmin(): User
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        return $admin;
    }

    private function createProductAssignment(
        Company $company,
        string $companyCode,
        string $description,
        string $createdAt,
    ): CompanyProduct {
        $product = MasterProduct::query()->create([
            'type' => 'product',
            'code' => $companyCode,
            'rubro' => 'ferreteria',
            'description' => $description,
            'is_active' => true,
        ]);
        $timestamp = Carbon::parse($createdAt);
        $assignment = new CompanyProduct([
            'company_id' => $company->getKey(),
            'master_product_id' => $product->getKey(),
            'company_code' => $companyCode,
            'price' => '25.0000',
            'currency' => 'PEN',
            'is_active' => true,
        ]);
        $assignment->created_at = $timestamp;
        $assignment->updated_at = $timestamp;
        $assignment->save();

        return $assignment;
    }

    /**
     * @return array{0: Company, 1: Company}
     */
    private function createDetailedCompanyRecords(): array
    {
        $firstCompany = Company::query()->create([
            'legal_name' => 'Empresa Lima',
            'tax_id' => '20123456789',
            'fiscal_address' => 'AV. PRUEBA 123',
            'local_address' => 'LOCAL PRINCIPAL',
            'email' => 'empresa@example.test',
            'phone' => '999999999',
            'employee_count' => 12,
            'registry_status' => 'ACTIVO',
            'tax_condition' => 'HABIDO',
            'sunat_ubigeo' => '150101',
            'primary_activity_number' => '4663',
            'activity_number' => '4659',
            'activity_detail' => '4663 — ACTIVIDAD PRINCIPAL',
            'ruc_representatives' => [
                [
                    'tipo_de_documento' => 'DNI',
                    'numero_de_documento' => '12345678',
                    'nombre' => 'REPRESENTANTE PRUEBA',
                    'cargo' => 'GERENTE',
                    'fecha_desde' => '2026-01-01',
                ],
            ],
            'is_active' => true,
        ]);
        $secondCompany = Company::query()->create([
            'legal_name' => 'Empresa Cusco',
            'tax_id' => '20234567891',
            'is_active' => true,
        ]);

        $client = MasterClient::query()->create([
            'legal_name' => 'Cliente detallado',
            'tax_id' => '20345678912',
            'fiscal_address' => 'AV. CLIENTE 456',
            'status' => MasterClient::STATUS_ACTIVE,
        ]);
        CompanyClient::query()->create([
            'company_id' => $firstCompany->getKey(),
            'master_client_id' => $client->getKey(),
            'delivery_address' => 'DIRECCIÓN DE ENTREGA',
            'status' => CompanyClient::STATUS_ACTIVE,
        ]);

        $product = MasterProduct::query()->create([
            'type' => 'product',
            'code' => 'PRO-001',
            'rubro' => 'ferreteria',
            'description' => 'Producto detallado',
            'is_active' => true,
        ]);
        CompanyProduct::query()->create([
            'company_id' => $firstCompany->getKey(),
            'master_product_id' => $product->getKey(),
            'company_code' => 'LIM-001',
            'price' => 125.50,
            'currency' => 'PEN',
            'is_active' => true,
        ]);

        $user = User::factory()->create([
            'username' => 'empleado.detallado',
            'email' => 'empleado@example.test',
            'first_names' => 'Empleado',
            'paternal_surname' => 'Detallado',
        ]);
        $area = Area::query()->create([
            'nombre' => 'Ventas',
            'descripcion' => 'Área comercial',
        ]);
        $role = Role::query()->where('name', 'admin_empresa')->firstOrFail();
        $role->area()->associate($area);
        $role->save();
        $user->assignRole($role);
        $firstCompany->areas()->attach($area->getKey());

        return [$firstCompany, $secondCompany];
    }
}
