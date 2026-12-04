<?php

namespace App\Services\Valuations;

use App\Models\CompanyProduct;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Collection;

class ValuationCalculator
{
    private const SCALE = 4;

    public function calculate(
        CompanyProduct $companyProduct,
        string $quantity,
        string $exchangeRate,
        string $taxRate,
    ): array {
        $sourcePrice = BigDecimal::of((string) $companyProduct->price);
        $quantityValue = BigDecimal::of($quantity);
        $exchangeRateValue = BigDecimal::of($exchangeRate);
        $taxRateValue = BigDecimal::of($taxRate);
        $taxFactor = BigDecimal::one()->plus(
            $taxRateValue->dividedBy('100', 8, RoundingMode::HalfUp),
        );

        if ($companyProduct->currency === 'PEN') {
            $unitPricePen = $sourcePrice;
            $unitPriceUsd = $sourcePrice->dividedBy($exchangeRateValue, self::SCALE, RoundingMode::HalfUp);
        } elseif ($companyProduct->currency === 'USD') {
            $unitPricePen = $sourcePrice->multipliedBy($exchangeRateValue);
            $unitPriceUsd = $sourcePrice;
        } else {
            throw new \InvalidArgumentException('La moneda del producto debe ser PEN o USD.');
        }

        $unitPricePen = $unitPricePen->toScale(self::SCALE, RoundingMode::HalfUp);
        $unitPriceUsd = $unitPriceUsd->toScale(self::SCALE, RoundingMode::HalfUp);
        $unitNetPen = $unitPricePen->dividedBy($taxFactor, self::SCALE, RoundingMode::HalfUp);
        $unitNetUsd = $unitPriceUsd->dividedBy($taxFactor, self::SCALE, RoundingMode::HalfUp);
        $lineTotalPen = $unitPricePen->multipliedBy($quantityValue)->toScale(self::SCALE, RoundingMode::HalfUp);
        $lineTotalUsd = $unitPriceUsd->multipliedBy($quantityValue)->toScale(self::SCALE, RoundingMode::HalfUp);
        $lineSubtotalPen = $unitNetPen->multipliedBy($quantityValue)->toScale(self::SCALE, RoundingMode::HalfUp);
        $lineSubtotalUsd = $unitNetUsd->multipliedBy($quantityValue)->toScale(self::SCALE, RoundingMode::HalfUp);

        return [
            'company_id' => $companyProduct->company_id,
            'company_product_id' => $companyProduct->id,
            'master_product_id' => $companyProduct->master_product_id,
            'product_code' => $companyProduct->company_code ?: $companyProduct->masterProduct->code,
            'product_description' => $companyProduct->masterProduct->description,
            'unit_of_measure' => $companyProduct->masterProduct->unit_of_measure,
            'quantity' => $quantityValue->toScale(self::SCALE, RoundingMode::HalfUp)->__toString(),
            'unit_weight' => $companyProduct->masterProduct->unit_weight,
            'source_price' => $sourcePrice->toScale(self::SCALE, RoundingMode::HalfUp)->__toString(),
            'source_currency' => $companyProduct->currency,
            'unit_price_pen' => $unitPricePen->__toString(),
            'unit_net_pen' => $unitNetPen->__toString(),
            'line_subtotal_pen' => $lineSubtotalPen->__toString(),
            'line_tax_pen' => $lineTotalPen->minus($lineSubtotalPen)->toScale(self::SCALE, RoundingMode::HalfUp)->__toString(),
            'line_total_pen' => $lineTotalPen->__toString(),
            'unit_price_usd' => $unitPriceUsd->__toString(),
            'unit_net_usd' => $unitNetUsd->__toString(),
            'line_subtotal_usd' => $lineSubtotalUsd->__toString(),
            'line_tax_usd' => $lineTotalUsd->minus($lineSubtotalUsd)->toScale(self::SCALE, RoundingMode::HalfUp)->__toString(),
            'line_total_usd' => $lineTotalUsd->__toString(),
            'total_weight' => $companyProduct->masterProduct->unit_weight === null
                ? null
                : BigDecimal::of((string) $companyProduct->masterProduct->unit_weight)
                    ->multipliedBy($quantityValue)
                    ->toScale(self::SCALE, RoundingMode::HalfUp)
                    ->__toString(),
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $lines
     * @return array<string, string>
     */
    public function summarize(Collection $lines): array
    {
        $totals = [
            'subtotal_pen' => BigDecimal::zero(),
            'tax_pen' => BigDecimal::zero(),
            'total_pen' => BigDecimal::zero(),
            'subtotal_usd' => BigDecimal::zero(),
            'tax_usd' => BigDecimal::zero(),
            'total_usd' => BigDecimal::zero(),
            'total_weight' => BigDecimal::zero(),
        ];

        $lineTotals = [
            'subtotal_pen' => 'line_subtotal_pen',
            'tax_pen' => 'line_tax_pen',
            'total_pen' => 'line_total_pen',
            'subtotal_usd' => 'line_subtotal_usd',
            'tax_usd' => 'line_tax_usd',
            'total_usd' => 'line_total_usd',
            'total_weight' => 'total_weight',
        ];

        foreach ($lines as $line) {
            foreach ($lineTotals as $totalKey => $lineKey) {
                if ($line[$lineKey] !== null) {
                    $totals[$totalKey] = $totals[$totalKey]->plus((string) $line[$lineKey]);
                }
            }
        }

        return collect($totals)
            ->map(fn (BigDecimal $value): string => $value->toScale(self::SCALE, RoundingMode::HalfUp)->__toString())
            ->all();
    }
}
