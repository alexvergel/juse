<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Quotation;
use App\Models\Valuation;
use App\Models\ValuationItem;
use App\Services\Formats\QuotationTemplate;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as Writer;
use Tests\TestCase;

class QuotationLabelsTest extends TestCase
{
    private function workbook(): Spreadsheet
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->mergeCells('B3:D3')->mergeCells('B7:C7');
        $sheet->fromArray([
            ['Empresa:', null, null, null, null, 'Cotización N°:'],
            ['RUC: 20123456789', null, null, null, null, 'Fecha de emisión:'],
            ['Moneda:'],
            ['Datos del cliente'],
            ['Razón social:', null, null, null, null, 'R.U.C.:'],
            ['Correo electrónico:'],
            ['CANT.', 'PRODUCTO', 'P.U. con IGV', 'UND', 'Cód.', 'Importe con IGV', 'Ítem'],
            [null, null, null, null, null, null, 1],
            ['Subtotal:'],
            ['IGV (18%)'],
            ['Total general:'],
        ], null, 'B3');

        return $book;
    }

    private function issuer(): Company
    {
        return new Company(['legal_name' => 'Comercial Ejemplo', 'tax_id' => '20123456789']);
    }

    public function test_detects_reordered_columns_combined_labels_and_totals_after_expansion(): void
    {
        $book = $this->workbook();
        $template = new QuotationTemplate;
        $map = $template->detect($book->getActiveSheet(), $this->issuer());
        $this->assertSame('E3', $map['fields']['empresa']);
        $this->assertSame('D7', $map['fields']['cliente']);
        $this->assertSame('H7', $map['fields']['ruc_cliente']);
        $this->assertTrue($map['gross']);
        $source = tempnam(sys_get_temp_dir(), 'labels');
        $out = tempnam(sys_get_temp_dir(), 'quotation');
        try {
            (new Writer($book))->save($source);
            $quote = new Quotation(['issuer_name' => 'Empresa al emitir', 'issuer_tax_id' => '20123456789', 'currency' => 'USD', 'issued_at' => '2026-11-08', 'quotation_number' => 'COT-99']);
            $valuation = new Valuation(['client_name' => 'Cliente real', 'client_tax_id' => '20987654321', 'tax_rate' => 18, 'subtotal_usd' => 200, 'tax_usd' => 36, 'total_usd' => 236]);
            $line = new ValuationItem(['product_code' => '001', 'product_description' => 'Ejemplo', 'unit_price_usd' => 118, 'line_total_usd' => 118, 'quantity' => 1]);
            $valuation->setRelation('items', collect([$line, clone $line]));
            $quote->setRelation('valuation', $valuation);
            $template->write($quote, $source, 'labels', $out, $map);
            $sheet = (new Xlsx)->load($out)->getActiveSheet();
            $this->assertSame('RUC: 20123456789', $sheet->getCell('B4')->getValue());
            $this->assertSame('08/11/2026', $sheet->getCell('H4')->getValue());
            $this->assertSame('Cliente real', $sheet->getCell('D7')->getValue());
            $this->assertSame('001', $sheet->getCell('F11')->getValue());
            $this->assertEquals(118, $sheet->getCell('D10')->getValue());
            $this->assertEquals(236, $sheet->getCell('C14')->getValue());
        } finally {
            unlink($source);
            unlink($out);
        }
    }

    public function test_rejects_another_issuer(): void
    {
        $company = $this->issuer();
        $company->tax_id = '20987654321';
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('RUC del emisor');
        (new QuotationTemplate)->detect($this->workbook()->getActiveSheet(), $company);
    }

    public function test_rejects_duplicate_destinations(): void
    {
        $sheet = $this->workbook()->getActiveSheet();
        $sheet->setCellValue('G8', 'RUC:');
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('ruc_cliente');
        (new QuotationTemplate)->detect($sheet, $this->issuer());
    }
}
