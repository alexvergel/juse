<?php

namespace App\Exports;

use App\Models\Area;
use App\Models\Company;
use App\Models\CompanyClient;
use App\Models\CompanyProduct;
use App\Models\MasterClient;
use App\Models\MasterProduct;
use App\Models\Role;
use App\Models\User;
use App\Support\Pen;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithDrawings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\BeforeSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use UnexpectedValueException;

class SystemReportExport implements FromCollection, ShouldAutoSize, WithCustomStartCell, WithDrawings, WithEvents, WithHeadings, WithMapping, WithStrictNullComparison, WithStyles, WithTitle
{
    /**
     * @param  list<array{label: string, value: string}>  $filterSummary
     */
    public function __construct(
        private readonly string $reportType,
        private readonly Builder $reportQuery,
        private readonly array $filterSummary,
        private readonly bool $completeData = false,
    ) {
        if (! array_key_exists($reportType, self::reportTypes())) {
            throw new UnexpectedValueException('El tipo de reporte no es válido.');
        }
    }

    /**
     * @return array<string, string>
     */
    public static function reportTypes(): array
    {
        return [
            'companies' => 'Empresas',
            'clients' => 'Clientes',
            'products' => 'Productos y repuestos',
            'company_products' => 'Productos asignados',
            'company_clients' => 'Clientes vinculados',
            'employees' => 'Empleados',
            'areas' => 'Áreas',
        ];
    }

    /**
     * @return list<string>
     */
    public static function columnHeadings(string $reportType, bool $completeData = false): array
    {
        if ($completeData) {
            return self::completeColumnHeadings($reportType);
        }

        return match ($reportType) {
            'companies' => ['Empresa', 'RUC', 'Estado', 'Registrada el'],
            'clients' => ['Cliente', 'RUC', 'Estado', 'Registrado el'],
            'products' => ['Tipo', 'Código', 'Descripción', 'Rubro', 'Estado', 'Registrado el'],
            'company_products' => ['Empresa', 'Código', 'Producto', 'Tipo', 'Precio', 'Moneda', 'Estado', 'Asignado el'],
            'company_clients' => ['Empresa', 'Cliente', 'RUC', 'Estado', 'Vinculado el'],
            'employees' => ['Empleado', 'Usuario', 'Correo', 'Estado', 'Registrado el'],
            'areas' => ['Área', 'Descripción', 'Empresas', 'Registrada el'],
            default => throw new UnexpectedValueException('El tipo de reporte no es válido.'),
        };
    }

    /**
     * @return list<string>
     */
    public static function pdfColumnHeadings(string $reportType, bool $completeData = false): array
    {
        if ($completeData) {
            return self::completeColumnHeadings($reportType);
        }

        return match ($reportType) {
            'companies' => self::columnHeadings($reportType),
            'clients' => self::columnHeadings($reportType),
            'products' => ['Tipo', 'Código', 'Descripción', 'Estado', 'Registrado el'],
            'company_products' => ['Empresa', 'Producto', 'Precio', 'Estado', 'Asignado el'],
            'company_clients' => ['Empresa', 'Cliente', 'Estado', 'Vinculado el'],
            'employees' => ['Empleado', 'Usuario', 'Correo', 'Estado', 'Registrado el'],
            'areas' => ['Área', 'Descripción', 'Empresas', 'Registrada el'],
            default => throw new UnexpectedValueException('El tipo de reporte no es válido.'),
        };
    }

    /**
     * @return list<string>
     */
    private static function completeColumnHeadings(string $reportType): array
    {
        return match ($reportType) {
            'companies' => [
                'ID',
                'Código empresa',
                'Razón social',
                'RUC',
                'Domicilio fiscal',
                'Domicilio local',
                'Correo',
                'Teléfono',
                'Contacto ventas',
                'Trabajadores',
                'Estado SUNAT',
                'Condición SUNAT',
                'Ubigeo SUNAT',
                'Ubigeo 13',
                'Buen contribuyente',
                'DNI ventas',
                'Ingreso ventas',
                'Contacto almacén',
                'DNI almacén',
                'Ingreso almacén',
                'Jefe almacén',
                'DNI jefe',
                'Ingreso jefe',
                'Gerente general',
                'Cargo gerente',
                'Inicio facturación',
                'Actividad de negocio',
                'Sucursal provisional',
                'Establecimientos RUC',
                'Representantes RUC',
                'Actividad secundaria',
                'Actividad principal',
                'Detalle actividad',
                'Observación',
                'Logotipo',
                'Color primario',
                'Color secundario',
                'Diseño cotización',
                'Tasa impuesto',
                'Días bloque producto',
                'Estado',
                'Creada el',
                'Actualizada el',
            ],
            'clients' => [
                'ID',
                'Creado por',
                'Razón social',
                'RUC',
                'DNI',
                'Logotipo',
                'Domicilio fiscal',
                'Correo',
                'Teléfono',
                'Estado',
                'Trabajadores',
                'Actividad principal',
                'Actividad secundaria',
                'REINFO',
                'Estado padrones',
                'Sede productiva',
                'Depósito',
                'Facturas/documentos',
                'GRR',
                'Transporte asumido por',
                'Solicitante/área',
                'Persona contacto',
                'DNI contacto',
                'Gerente',
                'Notas',
                'Fecha registro',
                'Creado el',
                'Actualizado el',
            ],
            'products' => [
                'ID',
                'Tipo',
                'Código',
                'Rubro',
                'Familia',
                'Subfamilia',
                'Categoría',
                'Precio catálogo',
                'Unidad',
                'Descripción',
                'Logotipo',
                'Peso',
                'Estado',
                'Creado el',
                'Actualizado el',
            ],
            'company_products' => [
                'ID asignación',
                'Empresa',
                'Código asignado',
                'Precio empresa',
                'Moneda',
                'Estado asignación',
                'Asignado el',
                'ID producto',
                'Tipo',
                'Código maestro',
                'Rubro',
                'Familia',
                'Subfamilia',
                'Categoría',
                'Precio catálogo',
                'Unidad',
                'Descripción',
                'Logotipo',
                'Peso',
                'Estado catálogo',
                'Producto creado el',
                'Producto actualizado el',
            ],
            'company_clients' => [
                'ID vinculación',
                'Empresa',
                'ID cliente',
                'Cliente',
                'RUC',
                'DNI',
                'Estado vínculo',
                'Domicilio entrega',
                'Sede productiva',
                'Depósito',
                'Facturas/documentos',
                'GRR',
                'Solicitante/área',
                'Persona contacto',
                'Domicilio fiscal',
                'Correo',
                'Teléfono',
                'Estado cliente',
                'Trabajadores',
                'Actividad principal',
                'Actividad secundaria',
                'REINFO',
                'Estado padrones',
                'Notas',
                'Vinculado el',
            ],
            'employees' => [
                'ID',
                'Correo',
                'Usuario',
                'Nombres',
                'Apellido paterno',
                'Apellido materno',
                'Aprobado',
                'Áreas y empresas',
                'Creado el',
                'Actualizado el',
            ],
            'areas' => [
                'ID',
                'Área',
                'Descripción',
                'Empresas asignadas',
                'Creada el',
                'Actualizada el',
            ],
            default => throw new UnexpectedValueException('El tipo de reporte no es válido.'),
        };
    }

    public function query(): Builder
    {
        return $this->reportQuery;
    }

    public function collection(): Collection
    {
        return $this->reportQuery->get();
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return self::columnHeadings($this->reportType, $this->completeData);
    }

    public function startCell(): string
    {
        return 'A7';
    }

    /**
     * @return array<string, callable>
     */
    public function registerEvents(): array
    {
        $filterLines = collect($this->filterSummary)
            ->map(fn (array $filter): string => "{$filter['label']}: {$filter['value']}")
            ->implode(' · ');

        return [
            BeforeSheet::class => function (BeforeSheet $event) use ($filterLines): void {
                $event->getDelegate()->getDelegate()->fromArray([
                    ['', '', 'JUNOVA · JUSE'],
                    [$this->reportTypes()[$this->reportType]],
                    ['Generado el '.now()->format('d/m/Y H:i')],
                    ['Filtros: '.($filterLines !== '' ? $this->spreadsheetText($filterLines) : 'Sin filtros')],
                    [],
                ], null, 'A1');
            },
        ];
    }

    /**
     * @return array<int, float|string>
     */
    public function map(mixed $row): array
    {
        return array_map(
            fn (mixed $value): string|float => $this->spreadsheetValue($value),
            $this->rawValues($row),
        );
    }

    /**
     * @return array<int, float|string>
     */
    public function displayValues(mixed $row): array
    {
        $values = $this->rawValues($row);
        foreach ($this->priceColumns() as $index => $companyPrice) {
            if (is_numeric($values[$index]) && (! $companyPrice || $row->currency === 'PEN')) {
                $values[$index] = Pen::format($values[$index]);
            }
        }

        return $values;
    }

    /** @return array<int, bool> Zero-based price columns, true when followed by a currency column. */
    private function priceColumns(): array
    {
        return match ($this->reportType) {
            'products' => $this->completeData ? [7 => false] : [],
            'company_products' => $this->completeData ? [3 => true, 14 => false] : [4 => true],
            default => [],
        };
    }

    private function rawValues(mixed $row): array
    {
        if ($this->completeData) {
            return match ($this->reportType) {
                'companies' => $this->completeCompany($row),
                'clients' => $this->completeClient($row),
                'products' => $this->completeProduct($row),
                'company_products' => $this->completeCompanyProduct($row),
                'company_clients' => $this->completeCompanyClient($row),
                'employees' => $this->completeEmployee($row),
                'areas' => $this->completeArea($row),
            };
        }

        return match ($this->reportType) {
            'companies' => $this->mapCompany($row),
            'clients' => $this->mapClient($row),
            'products' => $this->mapProduct($row),
            'company_products' => $this->mapCompanyProduct($row),
            'company_clients' => $this->mapCompanyClient($row),
            'employees' => $this->mapEmployee($row),
            'areas' => $this->mapArea($row),
        };
    }

    /**
     * @return array<int, float|string>
     */
    public function pdfValues(mixed $row): array
    {
        $values = $this->displayValues($row);

        if ($this->completeData) {
            return $values;
        }

        return match ($this->reportType) {
            'companies', 'clients' => $values,
            'products' => [$values[0], $values[1], $values[2], $values[4], $values[5]],
            'company_products' => [
                $values[0],
                "{$values[1]} · {$values[2]}",
                $values[4],
                $values[6],
                $values[7],
            ],
            'company_clients' => [$values[0], $values[1], $values[3], $values[4]],
            'employees' => $values,
            'areas' => $values,
        };
    }

    /**
     * @return array<int, string|float>
     */
    private function completeCompany(mixed $row): array
    {
        if (! $row instanceof Company) {
            throw new UnexpectedValueException('La exportación recibió una empresa inválida.');
        }

        return [
            $this->completeValue($row->getKey()),
            $this->completeValue($row->company_code),
            $this->completeValue($row->legal_name),
            $this->completeValue($row->tax_id),
            $this->completeValue($row->fiscal_address),
            $this->completeValue($row->local_address),
            $this->completeValue($row->email),
            $this->completeValue($row->phone),
            $this->completeValue($row->sales_contact),
            $this->completeValue($row->employee_count),
            $this->completeValue($row->registry_status),
            $this->completeValue($row->tax_condition),
            $this->completeValue($row->sunat_ubigeo),
            $this->completeValue($row->sunat_ubigeo_13),
            $this->completeValue($row->is_good_taxpayer),
            $this->completeValue($row->sales_contact_dni),
            $this->completeValue($row->sales_contact_hired_at),
            $this->completeValue($row->warehouse_contact),
            $this->completeValue($row->warehouse_contact_dni),
            $this->completeValue($row->warehouse_contact_hired_at),
            $this->completeValue($row->warehouse_manager),
            $this->completeValue($row->warehouse_manager_dni),
            $this->completeValue($row->warehouse_manager_hired_at),
            $this->completeValue($row->general_manager),
            $this->completeValue($row->general_manager_title),
            $this->completeValue($row->invoice_start_date),
            $this->completeValue($row->business_activity),
            $this->completeValue($row->provisional_branch),
            $this->formatRucEstablishments($row->ruc_establishments),
            $this->formatRucRepresentatives($row->ruc_representatives),
            $this->completeValue($row->activity_number),
            $this->completeValue($row->primary_activity_number),
            $this->completeValue($row->activity_detail),
            $this->completeValue($row->observation),
            $this->completeValue($row->logo_path),
            $this->completeValue($row->primary_color),
            $this->completeValue($row->secondary_color),
            $this->completeValue($row->quotation_layout),
            $this->completeValue($row->tax_rate),
            $this->completeValue($row->product_block_days),
            $row->is_active ? 'Activa' : 'Inactiva',
            $this->completeValue($row->created_at),
            $this->completeValue($row->updated_at),
        ];
    }

    /**
     * @return array<int, string|float>
     */
    private function completeClient(mixed $row): array
    {
        if (! $row instanceof MasterClient) {
            throw new UnexpectedValueException('La exportación recibió un cliente inválido.');
        }

        return [
            $this->completeValue($row->getKey()),
            $this->completeValue($row->created_by),
            $this->completeValue($row->legal_name),
            $this->completeValue($row->tax_id),
            $this->completeValue($row->dni),
            $this->completeValue($row->logo_path),
            $this->completeValue($row->fiscal_address),
            $this->completeValue($row->email),
            $this->completeValue($row->phone),
            MasterClient::statusLabel($row->status),
            $this->completeValue($row->employee_count),
            $this->completeValue($row->primary_activity),
            $this->completeValue($row->secondary_activity),
            $this->completeValue($row->reinfo),
            $this->completeValue($row->tax_registry_status),
            $this->completeValue($row->productive_site_address),
            $this->completeValue($row->deposit_address),
            $this->completeValue($row->invoice_documents),
            $this->completeValue($row->grr),
            $this->completeValue($row->transport_assumed_by),
            $this->completeValue($row->requester_area),
            $this->completeValue($row->contact_person),
            $this->completeValue($row->contact_person_dni),
            $this->completeValue($row->manager),
            $this->completeValue($row->notes),
            $this->completeValue($row->record_date),
            $this->completeValue($row->created_at),
            $this->completeValue($row->updated_at),
        ];
    }

    /**
     * @return array<int, string|float>
     */
    private function completeProduct(mixed $row): array
    {
        if (! $row instanceof MasterProduct) {
            throw new UnexpectedValueException('La exportación recibió un producto inválido.');
        }

        return [
            $this->completeValue($row->getKey()),
            $this->productType($row->type),
            $this->completeValue($row->code),
            $this->completeValue(MasterProduct::RUBROS[$row->rubro] ?? $row->rubro),
            $this->completeValue($row->family),
            $this->completeValue($row->subfamily),
            $this->completeValue($row->product_category),
            $row->price_pen === null ? '—' : (float) $row->price_pen,
            $this->completeValue($row->unit_of_measure),
            $this->completeValue($row->description),
            $this->completeValue($row->image_path),
            $this->completeValue($row->unit_weight),
            $row->is_active ? 'Activo' : 'Inactivo',
            $this->completeValue($row->created_at),
            $this->completeValue($row->updated_at),
        ];
    }

    /**
     * @return array<int, string|float>
     */
    private function completeCompanyProduct(mixed $row): array
    {
        if (! $row instanceof CompanyProduct) {
            throw new UnexpectedValueException('La exportación recibió una asignación de producto inválida.');
        }

        $product = $row->masterProduct;

        return [
            $this->completeValue($row->getKey()),
            $this->completeValue($row->company?->legal_name),
            $this->completeValue($row->company_code),
            $row->currency === 'PEN' && $row->price !== null ? (float) $row->price : $this->completeValue($row->price),
            $this->completeValue($row->currency),
            $row->is_active ? 'Activo' : 'Inactivo',
            $this->completeValue($row->created_at),
            $this->completeValue($product?->getKey()),
            $this->productType($product?->type),
            $this->completeValue($product?->code),
            $this->completeValue($product ? (MasterProduct::RUBROS[$product->rubro] ?? $product->rubro) : null),
            $this->completeValue($product?->family),
            $this->completeValue($product?->subfamily),
            $this->completeValue($product?->product_category),
            $product?->price_pen === null ? '—' : (float) $product?->price_pen,
            $this->completeValue($product?->unit_of_measure),
            $this->completeValue($product?->description),
            $this->completeValue($product?->image_path),
            $this->completeValue($product?->unit_weight),
            $product ? ($product->is_active ? 'Activo' : 'Inactivo') : '—',
            $this->completeValue($product?->created_at),
            $this->completeValue($product?->updated_at),
        ];
    }

    /**
     * @return array<int, string|float>
     */
    private function completeCompanyClient(mixed $row): array
    {
        if (! $row instanceof CompanyClient) {
            throw new UnexpectedValueException('La exportación recibió una vinculación de cliente inválida.');
        }

        $client = $row->masterClient;

        return [
            $this->completeValue($row->getKey()),
            $this->completeValue($row->company?->legal_name),
            $this->completeValue($client?->getKey()),
            $this->completeValue($client?->legal_name),
            $this->completeValue($client?->tax_id),
            $this->completeValue($client?->dni),
            MasterClient::statusLabel($row->status),
            $this->completeValue($row->delivery_address),
            $this->completeValue($row->productive_site_address),
            $this->completeValue($row->deposit_address),
            $this->completeValue($row->invoice_documents),
            $this->completeValue($row->grr),
            $this->completeValue($row->requester_area),
            $this->completeValue($row->contact_person),
            $this->completeValue($client?->fiscal_address),
            $this->completeValue($client?->email),
            $this->completeValue($client?->phone),
            $client ? MasterClient::statusLabel($client->status) : '—',
            $this->completeValue($client?->employee_count),
            $this->completeValue($client?->primary_activity),
            $this->completeValue($client?->secondary_activity),
            $this->completeValue($client?->reinfo),
            $this->completeValue($client?->tax_registry_status),
            $this->completeValue($client?->notes),
            $this->completeValue($row->created_at),
        ];
    }

    /**
     * @return array<int, string|float>
     */
    private function completeEmployee(mixed $row): array
    {
        if (! $row instanceof User) {
            throw new UnexpectedValueException('La exportación recibió un empleado inválido.');
        }

        $areaAssignments = $row->roles
            ->map(fn (Role $role): array => [
                'Rol' => $role->display_name,
                'Área' => $role->area?->nombre ?? 'Sin área',
                'Empresas' => $role->area?->companies
                    ->map(fn (Company $company): array => [
                        'Empresa' => $company->legal_name,
                        'RUC' => $company->tax_id,
                    ])
                    ->all() ?? [],
            ])
            ->all();

        return [
            $this->completeValue($row->getKey()),
            $this->completeValue($row->email),
            $this->completeValue($row->username),
            $this->completeValue($row->first_names),
            $this->completeValue($row->paternal_surname),
            $this->completeValue($row->maternal_surname),
            $row->is_approved ? 'Sí' : 'No',
            $this->formatAreaAssignments($areaAssignments),
            $this->completeValue($row->created_at),
            $this->completeValue($row->updated_at),
        ];
    }

    /**
     * @return array<int, string|float>
     */
    private function completeArea(mixed $row): array
    {
        if (! $row instanceof Area) {
            throw new UnexpectedValueException('La exportación recibió un área inválida.');
        }

        $companies = $row->companies
            ->map(fn (Company $company): array => [
                'Empresa' => $company->legal_name,
                'RUC' => $company->tax_id,
                'Asignada el' => $this->completeValue($company->pivot?->created_at),
            ])
            ->all();

        return [
            $this->completeValue($row->getKey()),
            $this->completeValue($row->nombre),
            $this->completeValue($row->descripcion),
            $this->formatAssignedCompanies($companies),
            $this->completeValue($row->created_at),
            $this->completeValue($row->updated_at),
        ];
    }

    /**
     * @return array<int|string, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        $lastColumn = Coordinate::stringFromColumnIndex(count(
            self::columnHeadings($this->reportType, $this->completeData),
        ));

        foreach ($this->priceColumns() as $index => $companyPrice) {
            $column = Coordinate::stringFromColumnIndex($index + 1);
            $lastRow = $sheet->getHighestDataRow();
            if (! $companyPrice && $lastRow >= 8) {
                $sheet->getStyle("{$column}8:{$column}{$lastRow}")->getNumberFormat()->setFormatCode(Pen::EXCEL_FORMAT);

                continue;
            }

            for ($row = 8; $row <= $lastRow; $row++) {
                if ($sheet->getCell([$index + 2, $row])->getValue() === 'PEN') {
                    $sheet->getStyle($column.$row)->getNumberFormat()->setFormatCode(Pen::EXCEL_FORMAT);
                }
            }
        }

        $sheet->mergeCells("C1:{$lastColumn}1");
        $sheet->mergeCells("A2:{$lastColumn}2");
        $sheet->mergeCells("A3:{$lastColumn}3");
        $sheet->mergeCells("A4:{$lastColumn}4");
        $sheet->getRowDimension(1)->setRowHeight(34);
        $sheet->getRowDimension(7)->setRowHeight(30);

        return [
            "A1:{$lastColumn}1" => [
                'font' => ['bold' => true, 'size' => 15, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F2942']],
            ],
            "A2:{$lastColumn}2" => [
                'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '087F99']],
            ],
            "A3:{$lastColumn}4" => [
                'font' => ['size' => 9, 'color' => ['rgb' => '475569']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F4F7FA']],
            ],
            "A7:{$lastColumn}7" => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '087F99']],
                'alignment' => ['horizontal' => 'left', 'vertical' => 'center', 'wrapText' => true],
            ],
            "A8:{$lastColumn}{$sheet->getHighestRow()}" => [
                'alignment' => ['vertical' => 'top', 'wrapText' => true],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => 'thin',
                        'color' => ['rgb' => 'D7DEE8'],
                    ],
                ],
            ],
        ];
    }

    /**
     * @return list<Drawing>
     */
    public function drawings(): array
    {
        $drawing = new Drawing;
        $drawing->setName('JUNOVA');
        $drawing->setDescription('JUNOVA');
        $drawing->setPath(public_path('images/junova-mark-light.svg'));
        $drawing->setHeight(28);
        $drawing->setCoordinates('A1');
        $drawing->setOffsetX(7);
        $drawing->setOffsetY(5);

        return [$drawing];
    }

    public function title(): string
    {
        return $this->reportTypes()[$this->reportType];
    }

    /**
     * @return array<int, string>
     */
    private function mapCompany(mixed $row): array
    {
        if (! $row instanceof Company) {
            throw new UnexpectedValueException('La exportación recibió una empresa inválida.');
        }

        return [
            $this->text($row->legal_name),
            $this->text($row->tax_id),
            $row->is_active ? 'Activa' : 'Inactiva',
            $this->createdAt($row),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function mapClient(mixed $row): array
    {
        if (! $row instanceof MasterClient) {
            throw new UnexpectedValueException('La exportación recibió un cliente inválido.');
        }

        return [
            $this->text($row->legal_name),
            $this->text($row->tax_id),
            MasterClient::statusLabel($row->status),
            $this->createdAt($row),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function mapProduct(mixed $row): array
    {
        if (! $row instanceof MasterProduct) {
            throw new UnexpectedValueException('La exportación recibió un producto inválido.');
        }

        return [
            $this->productType($row->type),
            $this->text($row->code),
            $this->text($row->description),
            $this->text(MasterProduct::RUBROS[$row->rubro] ?? $row->rubro),
            $row->is_active ? 'Activo' : 'Inactivo',
            $this->createdAt($row),
        ];
    }

    /**
     * @return array<int, float|string>
     */
    private function mapCompanyProduct(mixed $row): array
    {
        if (! $row instanceof CompanyProduct) {
            throw new UnexpectedValueException('La exportación recibió una asignación de producto inválida.');
        }

        $product = $row->masterProduct;

        return [
            $this->text($row->company?->legal_name),
            $this->text(filled($row->company_code) ? $row->company_code : $product?->code),
            $this->text($product?->description),
            $this->productType($product?->type),
            (float) $row->price,
            $this->text($row->currency),
            $row->is_active ? 'Activo' : 'Inactivo',
            $this->createdAt($row),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function mapCompanyClient(mixed $row): array
    {
        if (! $row instanceof CompanyClient) {
            throw new UnexpectedValueException('La exportación recibió una vinculación de cliente inválida.');
        }

        return [
            $this->text($row->company?->legal_name),
            $this->text($row->masterClient?->legal_name),
            $this->text($row->masterClient?->tax_id),
            MasterClient::statusLabel($row->status),
            $this->createdAt($row),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function mapEmployee(mixed $row): array
    {
        if (! $row instanceof User) {
            throw new UnexpectedValueException('La exportación recibió un empleado inválido.');
        }

        return [
            $this->text($row->name),
            $this->text($row->username),
            $this->text($row->email),
            $row->is_approved ? 'Aprobado' : 'Pendiente',
            $this->createdAt($row),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function mapArea(mixed $row): array
    {
        if (! $row instanceof Area) {
            throw new UnexpectedValueException('La exportación recibió un área inválida.');
        }

        return [
            $this->text($row->nombre),
            $this->text($row->descripcion),
            (string) ($row->companies_count ?? 0),
            $this->createdAt($row),
        ];
    }

    private function productType(?string $type): string
    {
        return match ($type) {
            'product' => 'Producto',
            'spare_part' => 'Repuesto',
            default => $this->text($type),
        };
    }

    private function createdAt(
        Area|Company|CompanyClient|CompanyProduct|MasterClient|MasterProduct|User $record,
    ): string {
        $createdAt = $record->getAttribute('created_at');

        return $createdAt instanceof DateTimeInterface
            ? $createdAt->format('d/m/Y H:i')
            : '—';
    }

    private function text(?string $value): string
    {
        return filled($value) ? $value : '—';
    }

    private function completeValue(mixed $value): string|float
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('d/m/Y H:i');
        }

        if (is_bool($value)) {
            return $value ? 'Sí' : 'No';
        }

        if (is_array($value) || is_object($value)) {
            return $this->formatReadableCollection($value);
        }

        if (is_int($value)) {
            return (float) $value;
        }

        if (is_float($value)) {
            return $value;
        }

        return is_string($value) && trim($value) !== '' ? $value : '—';
    }

    private function formatAreaAssignments(mixed $assignments): string
    {
        if (! is_array($assignments) || $assignments === []) {
            return '—';
        }

        $lines = array_map(function (array $assignment): string {
            $companies = is_array($assignment['Empresas'] ?? null)
                ? $this->formatAssignedCompanies($assignment['Empresas'])
                : '—';

            return implode(' — ', [
                'Rol: '.($assignment['Rol'] ?? '—'),
                'Área: '.($assignment['Área'] ?? '—'),
                'Empresas: '.$companies,
            ]);
        }, $assignments);

        return implode(' | ', $lines);
    }

    private function formatAssignedCompanies(mixed $companies): string
    {
        if (! is_array($companies) || $companies === []) {
            return '—';
        }

        $lines = array_map(function (array $company): string {
            $companyName = $this->formatRucText($company['Empresa'] ?? null) ?? '—';
            $taxId = $this->formatRucText($company['RUC'] ?? null);
            $assignedAt = $this->formatRucText($company['Asignada el'] ?? null);
            $details = $taxId === null ? $companyName : "{$companyName} (RUC {$taxId})";

            return $assignedAt === null ? $details : "{$details} — Asignada el {$assignedAt}";
        }, $companies);

        return implode(' | ', $lines);
    }

    private function formatReadableCollection(mixed $value): string
    {
        if (is_object($value) && method_exists($value, 'toArray')) {
            $value = $value->toArray();
        }

        if (! is_array($value) || $value === []) {
            return '—';
        }

        if (array_is_list($value)) {
            $items = array_map(
                fn (mixed $item): string => $this->formatReadableItem($item),
                $value,
            );

            return implode(' | ', $items);
        }

        $fields = [];

        foreach ($value as $key => $item) {
            $fields[] = "{$key}: ".$this->formatReadableItem($item);
        }

        return implode(' · ', $fields);
    }

    private function formatReadableItem(mixed $value): string
    {
        if (is_array($value) || is_object($value)) {
            return $this->formatReadableCollection($value);
        }

        return $this->completeValue($value);
    }

    private function formatRucEstablishments(mixed $establishments): string
    {
        if (! is_array($establishments) || $establishments === []) {
            return '—';
        }

        $lines = array_map(
            fn (array $establishment): string => implode(' — ', array_filter([
                $this->formatRucText($establishment['codigo'] ?? null),
                $this->formatRucText($establishment['tipo_de_establecimiento'] ?? null),
                $this->formatRucText(
                    $establishment['direccion_completa'] ?? $establishment['direccion'] ?? null,
                ),
                $this->formatRucText($establishment['ubigeo_sunat'] ?? null),
            ], fn (?string $value): bool => $value !== null)),
            $establishments,
        );

        return $lines === [] ? '—' : implode(' | ', $lines);
    }

    private function formatRucRepresentatives(mixed $representatives): string
    {
        if (! is_array($representatives) || $representatives === []) {
            return '—';
        }

        $lines = array_map(
            fn (array $representative): string => implode(' — ', array_filter([
                $this->formatRucText($representative['nombre'] ?? null),
                $this->formatRucText($representative['cargo'] ?? null),
                $this->formatRucText($representative['numero_de_documento'] ?? null),
                $this->formatRucText($representative['fecha_desde'] ?? null),
            ], fn (?string $value): bool => $value !== null)),
            $representatives,
        );

        return $lines === [] ? '—' : implode(' | ', $lines);
    }

    private function formatRucText(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $text = trim((string) $value);

        return $text === '' || $text === '-' ? null : $text;
    }

    private function spreadsheetText(string $value): string
    {
        return preg_match('/^[\x00-\x20]*[=+\-@]/', $value) === 1
            ? "'".$value
            : $value;
    }

    private function spreadsheetValue(mixed $value): string|float
    {
        if (is_string($value)) {
            return $this->spreadsheetText($value);
        }

        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        throw new UnexpectedValueException('La exportación contiene un valor de celda inválido.');
    }
}
