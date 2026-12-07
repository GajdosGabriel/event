<?php

namespace Tests\Unit\OpenAI;

use App\Services\OpenAI\ChatGPT;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class EventYearGuardTest extends TestCase
{
    private function start(string $startAt, string $text): string
    {
        $method = new \ReflectionMethod(ChatGPT::class, 'enforceCurrentOrFutureYear');

        return $method->invoke(new ChatGPT, ['start_at' => $startAt], Carbon::parse('2026-12-07 15:20'), $text)['start_at'];
    }

    public function test_invented_next_year_is_pulled_back(): void
    {
        $this->assertSame('2026-12-07 11:30:00', $this->start('2027-12-07 11:30:00', 'Pondelok 7. decembra'));
    }

    public function test_stated_or_necessary_next_year_stays(): void
    {
        $this->assertSame('2027-12-07 11:30:00', $this->start('2027-12-07 11:30:00', '7. decembra 2027'));
        $this->assertSame('2027-01-09 09:00:00', $this->start('2027-01-09 09:00:00', 'Sobota 9. januára'));
    }
}
