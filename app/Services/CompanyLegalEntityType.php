<?php

namespace App\Services;

use LogicException;

enum CompanyLegalEntityType: string
{
    case SociedadAnonimaCerradaSimplificada = 'S.A.C.S.';
    case EmpresaIndividualResponsabilidadLimitada = 'E.I.R.L.';
    case SociedadResponsabilidadLimitada = 'S.R.L.';
    case SociedadAnonimaAbierta = 'S.A.A.';
    case SociedadAnonimaCerrada = 'S.A.C.';
    case SociedadAnonima = 'S.A.';

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::SociedadAnonima->value => self::SociedadAnonima->value,
            self::SociedadAnonimaCerrada->value => self::SociedadAnonimaCerrada->value,
            self::SociedadAnonimaAbierta->value => self::SociedadAnonimaAbierta->value,
            self::SociedadResponsabilidadLimitada->value => self::SociedadResponsabilidadLimitada->value,
            self::EmpresaIndividualResponsabilidadLimitada->value => self::EmpresaIndividualResponsabilidadLimitada->value,
            self::SociedadAnonimaCerradaSimplificada->value => self::SociedadAnonimaCerradaSimplificada->value,
        ];
    }

    public static function fromLegalName(?string $legalName): ?self
    {
        if ($legalName === null) {
            return null;
        }

        foreach (self::cases() as $type) {
            if (preg_match($type->suffixPattern(), $legalName) === 1) {
                return $type;
            }
        }

        return null;
    }

    public static function withoutSuffix(string $legalName): string
    {
        $type = self::fromLegalName($legalName);

        if ($type === null) {
            return $legalName;
        }

        $result = preg_replace($type->suffixPattern(), '', $legalName, 1);

        if ($result === null) {
            throw new LogicException('No se pudo normalizar el tipo societario de la razón social.');
        }

        return rtrim($result, " \t\n\r\0\x0B,;()./-");
    }

    public function appendTo(string $legalName): string
    {
        return trim(self::withoutSuffix($legalName).' '.$this->value);
    }

    private function suffixPattern(): string
    {
        $letters = str_split(str_replace('.', '', $this->value));
        $pattern = implode('\s*\.?\s*', $letters);

        return '/(?:^|[\s,;().\/-])'.$pattern.'\.?\s*$/iu';
    }
}
