<?php

namespace App\Services;

use Illuminate\Support\Str;

class CompanyActivityCatalog
{
    private const array DETAILS = [
        '4663' => 'VENTA AL POR MAYOR DE MATERIALES DE CONSTRUCCIÓN, ARTÍCULOS DE FERRETERÍA Y EQUIPO Y MATERIALES DE FONTANERÍA Y CALEFACCIÓN',
        '4659' => 'VENTA AL POR MAYOR DE OTROS TIPOS DE MAQUINARIA Y EQUIPO',
        '4641' => 'VENTA AL POR MAYOR DE PRODUCTOS TEXTILES, PRENDAS DE VESTIR Y CALZADO',
        '4530' => 'VENTA DE PARTES, PIEZAS Y ACCESORIOS PARA VEHÍCULOS AUTOMOTORES',
        '6110' => 'ACTIVIDADES DE TELECOMUNICACIONES ALÁMBRICAS',
        '4690' => 'VENTA AL POR MAYOR NO ESPECIALIZADA',
        '4752' => 'VENTA AL POR MENOR DE ARTÍCULOS DE FERRETERÍA, PINTURAS Y PRODUCTOS DE VIDRIO EN COMERCIOS ESPECIALIZADOS',
        '4630' => 'VENTA AL POR MAYOR DE ALIMENTOS, BEBIDAS Y TABACO',
        '4761' => 'VENTA AL POR MENOR DE LIBROS, PERIÓDICOS Y ARTÍCULOS DE PAPELERÍA EN COMERCIOS ESPECIALIZADOS',
        '4719' => 'OTRAS ACTIVIDADES DE VENTA AL POR MENOR EN COMERCIOS NO ESPECIALIZADOS',
    ];

    /**
     * @return array<int, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (array_keys(self::DETAILS) as $activityNumber) {
            $options[$activityNumber] = $activityNumber;
        }

        return $options;
    }

    /**
     * @return array<int, string>
     */
    public static function numbers(mixed $activityNumbers): array
    {
        if (is_int($activityNumbers)) {
            $activityNumbers = [$activityNumbers];
        } elseif (is_string($activityNumbers)) {
            $activityNumbers = self::splitActivityNumbers($activityNumbers);
        } elseif (! is_array($activityNumbers)) {
            return [];
        }

        $normalizedActivityNumbers = [];

        foreach ($activityNumbers as $number) {
            if (! is_string($number) && ! is_int($number)) {
                continue;
            }

            $number = trim((string) $number);

            if (isset(self::DETAILS[$number])) {
                $normalizedActivityNumbers[$number] = $number;
            }
        }

        return array_values($normalizedActivityNumbers);
    }

    public static function description(mixed $activityNumber): ?string
    {
        if (! is_string($activityNumber) && ! is_int($activityNumber)) {
            return null;
        }

        $activityNumber = trim((string) $activityNumber);

        return self::DETAILS[$activityNumber] ?? null;
    }

    /**
     * @param  array<mixed>  $activityDescriptions
     * @return array<int, string>
     */
    public static function numbersForDescriptions(array $activityDescriptions): array
    {
        $numbers = [];

        foreach ($activityDescriptions as $description) {
            if (! is_string($description)) {
                continue;
            }

            $number = self::numberForDescription($description);

            if ($number !== null) {
                $numbers[$number] = $number;
            }
        }

        return array_values($numbers);
    }

    public static function hasOnlyKnownNumbers(mixed $activityNumbers): bool
    {
        if ($activityNumbers === null || $activityNumbers === '') {
            return true;
        }

        if (is_int($activityNumbers)) {
            $activityNumbers = [$activityNumbers];
        } elseif (is_string($activityNumbers)) {
            $activityNumbers = self::splitActivityNumbers($activityNumbers);
        } elseif (! is_array($activityNumbers)) {
            return false;
        }

        foreach ($activityNumbers as $number) {
            if (! is_string($number) && ! is_int($number)) {
                return false;
            }

            $number = trim((string) $number);

            if ($number !== '' && ! isset(self::DETAILS[$number])) {
                return false;
            }
        }

        return true;
    }

    public static function serialize(mixed $activityNumbers): ?string
    {
        $activityNumbers = self::numbers($activityNumbers);

        return $activityNumbers === [] ? null : implode(',', $activityNumbers);
    }

    public static function detail(mixed $activityNumbers, mixed $primaryActivityNumber = null): ?string
    {
        $activityDetails = [];
        $primaryActivityNumber = is_string($primaryActivityNumber) || is_int($primaryActivityNumber)
            ? trim((string) $primaryActivityNumber)
            : null;

        if ($primaryActivityNumber !== null && isset(self::DETAILS[$primaryActivityNumber])) {
            $activityDetails[] = $primaryActivityNumber.' — '.self::DETAILS[$primaryActivityNumber].' (PRINCIPAL)';
        }

        foreach (self::numbers($activityNumbers) as $number) {
            if ($number === $primaryActivityNumber) {
                continue;
            }

            $activityDetails[] = $number.' — '.self::DETAILS[$number].' (SECUNDARIA)';
        }

        return $activityDetails === [] ? null : implode("\n", $activityDetails);
    }

    private static function numberForDescription(string $description): ?string
    {
        $description = self::normalizedDescription($description);

        if ($description === '') {
            return null;
        }

        if (preg_match('/\A(\d{4})(?:\b|[^A-Z0-9])/', $description, $matches) === 1
            && isset(self::DETAILS[$matches[1]])) {
            return $matches[1];
        }

        foreach (self::DETAILS as $number => $detail) {
            $detail = self::normalizedDescription($detail);

            if ($description === $detail) {
                return $number;
            }
        }

        if (Str::length($description) < 30) {
            return null;
        }

        foreach (self::DETAILS as $number => $detail) {
            if (str_contains(self::normalizedDescription($detail), $description)) {
                return $number;
            }
        }

        return null;
    }

    private static function normalizedDescription(string $description): string
    {
        return Str::upper(Str::squish(Str::ascii($description)));
    }

    /**
     * @return list<string>
     */
    private static function splitActivityNumbers(string $activityNumbers): array
    {
        return preg_split('/[,;\/]+/', $activityNumbers, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }
}
