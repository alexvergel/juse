<?php

namespace Tests\Unit\Services;

use App\Services\Valuations\ProductBlocker;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProductBlockerTest extends TestCase
{
    public static function equivalentRegistrationTimes(): array
    {
        return [
            'Lima' => ['2028-02-28T23:30:00-05:00'],
            'UTC' => ['2028-02-29T04:30:00Z'],
        ];
    }

    #[DataProvider('equivalentRegistrationTimes')]
    public function test_explicit_offsets_give_the_same_block_deadline(string $registeredAt): void
    {
        $blocker = new ProductBlocker;
        $this->travelTo(Carbon::parse('2028-03-01 04:29:59', 'UTC'));

        $deadline = $blocker->blockedUntil($registeredAt, 1);
        $this->assertNotNull($deadline);
        $this->assertSame('2028-02-29 23:30:00', $deadline->setTimezone('America/Lima')->toDateTimeString());
        $this->assertSame('2028-03-01 04:30:00', $deadline->utc()->toDateTimeString());

        $this->travel(1)->second();
        $this->assertNull($blocker->blockedUntil($registeredAt, 1));
        $this->travel(1)->second();
        $this->assertNull($blocker->blockedUntil($registeredAt, 1));
    }
}
