<?php

namespace App\Filament\Resources\Companies\Schemas;

use Filament\Schemas\Components\StateCasts\Contracts\StateCast;

class ActivityNumbersStateCast implements StateCast
{
    public function get(mixed $state): array
    {
        return $this->normalize($state);
    }

    public function set(mixed $state): array
    {
        return $this->normalize($state);
    }

    /**
     * @return array<string>
     */
    private function normalize(mixed $state): array
    {
        if (is_string($state)) {
            $state = explode(',', $state);
        } elseif (! is_array($state)) {
            return [];
        }

        $activityNumbers = [];

        foreach ($state as $activityNumber) {
            if (! is_string($activityNumber) && ! is_int($activityNumber)) {
                continue;
            }

            $activityNumber = trim((string) $activityNumber);

            if ($activityNumber !== '') {
                $activityNumbers[] = $activityNumber;
            }
        }

        return $activityNumbers;
    }
}
