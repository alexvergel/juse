<?php

namespace App\Observers;

use App\Models\Company;
use App\Services\CompanyCodeGenerator;

class CompanyObserver
{
    public function __construct(private CompanyCodeGenerator $companyCodeGenerator) {}

    public function saving(Company $company): void
    {
        $legalName = $company->getAttribute('legal_name');

        if (! \is_string($legalName) || trim($legalName) === '') {
            return;
        }

        $company->setAttribute(
            'company_code',
            $this->companyCodeGenerator->uniqueCode($legalName, $company),
        );
    }
}
