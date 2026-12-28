<?php

namespace App\Support;

final class Pen
{
    public const EXCEL_FORMAT = '#,##0.00';

    public static function format(string|float|int $state): string
    {
        return number_format((float) $state, 2, '.', ',');
    }
}
