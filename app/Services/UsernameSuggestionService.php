<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Str;

class UsernameSuggestionService
{
    /**
     * @return list<string>
     */
    public function suggest(string $firstNames, string $paternalSurname, ?string $maternalSurname = null): array
    {
        $first = $this->normalize($firstNames);
        $paternal = $this->normalize($paternalSurname);
        $maternal = $this->normalize($maternalSurname ?? '');

        if ($first === '' || $paternal === '') {
            return [];
        }

        $source = $first.$paternal.$maternal;
        $candidates = [
            $this->fit(Str::substr($first, 0, 4).Str::substr($paternal, 0, 4), $source),
            $this->fit(Str::substr($first, 0, 3).Str::substr($paternal, 0, 5), $source),
            $this->fit(
                Str::substr($first, 0, 1).Str::substr($paternal, 0, 6).Str::substr($first, 1, 1),
                $source,
            ),
            $this->fit(Str::substr($paternal, 0, 4).Str::substr($first, 0, 4), $source),
            $this->fit(Str::substr($first, 0, 2).Str::substr($paternal, 0, 3).Str::substr($maternal, 0, 3), $source),
        ];

        $base = $this->fit($source, $source);

        for ($attempt = 0; $attempt < 64; $attempt++) {
            $suffix = '';
            $suffixNumber = $attempt;

            for ($position = 0; $position < 4; $position++) {
                $suffix = chr(97 + ($suffixNumber % 26)).$suffix;
                $suffixNumber = intdiv($suffixNumber, 26);
            }

            $candidates[] = Str::substr($base, 0, 4).$suffix;
        }

        $candidates = array_values(array_unique($candidates));
        $takenUsernames = User::withTrashed()
            ->whereIn('username', $candidates)
            ->pluck('username')
            ->all();
        $takenUsernames = array_fill_keys($takenUsernames, true);
        $suggestions = [];

        foreach ($candidates as $candidate) {
            if (isset($takenUsernames[$candidate])) {
                continue;
            }

            $suggestions[] = $candidate;

            if (count($suggestions) === 4) {
                break;
            }
        }

        return $suggestions;
    }

    private function normalize(string $value): string
    {
        return preg_replace('/[^a-z]/', '', Str::lower(Str::ascii($value))) ?? '';
    }

    private function fit(string $value, string $source): string
    {
        $letters = $this->normalize($value);
        $padding = $this->normalize($source) ?: 'orbit';

        while (Str::length($letters) < 8) {
            $letters .= Str::substr($padding, Str::length($letters) % Str::length($padding), 1);
        }

        return Str::substr($letters, 0, 8);
    }
}
