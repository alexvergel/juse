<?php

namespace App\Services;

use App\Models\Company;
use Illuminate\Support\Str;

class CompanyCodeGenerator
{
    private const array LEGAL_ENTITY_SUFFIXES = [
        ['S', 'A', 'C', 'S'],
        ['S', 'C', 'R', 'L'],
        ['E', 'I', 'R', 'L'],
        ['I', 'R', 'L'],
        ['S', 'A', 'S'],
        ['S', 'A', 'A'],
        ['S', 'A', 'C'],
        ['S', 'EN', 'C', 'POR', 'A'],
        ['S', 'EN', 'C'],
        ['S', 'E', 'N', 'C'],
        ['S', 'R', 'L'],
        ['S', 'N', 'C'],
        ['S', 'A'],
        ['S', 'C'],
        ['EMPRESA', 'INDIVIDUAL', 'DE', 'RESPONSABILIDAD', 'LIMITADA'],
        ['SOCIEDAD', 'COMERCIAL', 'DE', 'RESPONSABILIDAD', 'LIMITADA'],
        ['SOCIEDAD', 'CIVIL', 'DE', 'RESPONSABILIDAD', 'LIMITADA'],
        ['SOCIEDAD', 'POR', 'ACCIONES', 'CERRADA', 'SIMPLIFICADA'],
        ['SOCIEDAD', 'EN', 'COMANDITA', 'POR', 'ACCIONES'],
        ['SOCIEDAD', 'EN', 'COMANDITA', 'SIMPLE'],
        ['SOCIEDAD', 'ANONIMA', 'CERRADA'],
        ['SOCIEDAD', 'ANONIMA', 'ABIERTA'],
        ['SOCIEDAD', 'COLECTIVA'],
        ['SOCIEDAD', 'ANONIMA'],
        ['SOCIEDAD', 'CIVIL'],
    ];

    private const array CONNECTING_WORDS = [
        'Y',
        'E',
        'DE',
        'DEL',
        'LA',
        'LAS',
        'EL',
        'LOS',
        'EN',
        'PARA',
        'POR',
        'CON',
        'AL',
        'THE',
        'AND',
    ];

    public function baseCode(string $legalName): string
    {
        $normalizedName = Str::ascii(Str::upper(CompanyLegalEntityType::withoutSuffix($legalName)));
        $words = preg_split('/[^A-Z0-9]+/', $normalizedName, -1, PREG_SPLIT_NO_EMPTY);

        if (! \is_array($words)) {
            return 'EMP';
        }

        $words = $this->removeLegalEntitySuffixes($words);
        $initials = '';

        foreach ($words as $word) {
            if (! \in_array($word, self::CONNECTING_WORDS, true)) {
                $initials .= $word[0];
            }
        }

        return Str::substr($initials === '' ? 'EMP' : $initials, 0, 30);
    }

    public function uniqueCode(string $legalName, ?Company $company = null): string
    {
        $baseCode = $this->baseCode($legalName);
        $candidate = $baseCode;
        $suffixNumber = 1;

        while ($this->codeExists($candidate, $company)) {
            $suffix = (string) ++$suffixNumber;
            $candidate = substr($baseCode, 0, 30 - \strlen($suffix)).$suffix;
        }

        return $candidate;
    }

    /**
     * @param  list<string>  $words
     * @return list<string>
     */
    private function removeLegalEntitySuffixes(array $words): array
    {
        do {
            $suffixRemoved = false;

            foreach (self::LEGAL_ENTITY_SUFFIXES as $suffix) {
                if (\array_slice($words, -\count($suffix)) !== $suffix) {
                    continue;
                }

                array_splice($words, -\count($suffix));
                $suffixRemoved = true;

                break;
            }
        } while ($suffixRemoved);

        return $words;
    }

    private function codeExists(string $code, ?Company $company): bool
    {
        $query = Company::query()
            ->where('company_code', $code);

        if ($company instanceof Company && $company->exists) {
            $query->where('id', '!=', $company->getKey());
        }

        return $query->exists();
    }
}
