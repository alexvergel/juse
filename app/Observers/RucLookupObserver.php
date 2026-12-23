<?php

namespace App\Observers;

use App\Models\Company;
use App\Models\MasterClient;
use App\Services\RucLookupSynchronizer;

class RucLookupObserver
{
    public function __construct(private RucLookupSynchronizer $synchronizer) {}

    public function saved(Company|MasterClient $record): void
    {
        $this->synchronizer->sync($record);
    }
}
