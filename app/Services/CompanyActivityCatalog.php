<?php

namespace App\Services;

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
            $activityNumbers = explode(',', $activityNumbers);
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

    public static function hasOnlyKnownNumbers(mixed $activityNumbers): bool
    {
        if ($activityNumbers === null || $activityNumbers === '') {
            return true;
        }

        if (is_int($activityNumbers)) {
            $activityNumbers = [$activityNumbers];
        } elseif (is_string($activityNumbers)) {
            $activityNumbers = explode(',', $activityNumbers);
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

    public static function detail(mixed $activityNumbers): ?string
    {
        $activityDetails = [];

        foreach (self::numbers($activityNumbers) as $number) {
            $activityDetails[] = $number.' — '.self::DETAILS[$number];
        }

        return $activityDetails === [] ? null : implode("\n", $activityDetails);
    }
}
