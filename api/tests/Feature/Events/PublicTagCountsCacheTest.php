<?php

namespace Tests\Feature\Events;

use App\Enums\ModelStatus;
use App\Models\Event;
use App\Models\Tag;
use Illuminate\Cache\Events\KeyWritten;
use Illuminate\Support\Facades\Event as EventBus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestSupport\EventSetupTest;

class PublicTagCountsCacheTest extends EventSetupTest
{
    /** @var array<int, string> */
    private array $writtenKeys = [];

    protected function setUp(): void
    {
        parent::setUp();

        Event::query()->whereKey($this->futureEvent->id)->update([
            'status' => ModelStatus::Published->value,
            'start_at' => now()->addWeek(),
            'end_at' => now()->addWeek()->addHours(3),
        ]);

        foreach (['koncert' => 'format', 'folklor' => 'topic'] as $slug => $group) {
            $tag = Tag::query()->create([
                'group' => $group, 'slug' => $slug, 'name' => $slug, 'sort_order' => 0, 'is_active' => true,
            ]);

            $this->futureEvent->tags()->attach($tag->id, [
                'confidence' => 100, 'source' => 'ai', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        EventBus::listen(KeyWritten::class, function (KeyWritten $written): void {
            if (str_starts_with($written->key, 'tags:counts:')) {
                $this->writtenKeys[] = $written->key;
            }
        });
    }

    /** @return array<string, array{string}> */
    public static function repeatedSelections(): array
    {
        return [
            'bez filtra' => [''],
            'jeden štítok' => ['tags=koncert'],
            'ten istý štítok dvakrát' => ['tags=koncert,koncert'],
        ];
    }

    #[Test]
    #[DataProvider('repeatedSelections')]
    public function counts_of_a_repeated_selection_are_cached(string $query): void
    {
        $this->getJson('/api/tags?'.$query)->assertOk();

        $this->assertCount(1, $this->writtenKeys);
    }

    /** @return array<string, array{string}> */
    public static function longTailSelections(): array
    {
        return [
            'viac štítkov' => ['tags=koncert,folklor'],
            'hľadanie' => ['search=koncert'],
            'poloha' => ['latitude=48.15&longitude=17.11&radius_km=20'],
        ];
    }

    #[Test]
    #[DataProvider('longTailSelections')]
    public function counts_of_a_long_tail_selection_are_not_cached(string $query): void
    {
        $this->getJson('/api/tags?'.$query)->assertOk();

        $this->assertSame([], $this->writtenKeys);
    }

    #[Test]
    public function uncached_counts_are_still_computed(): void
    {
        $groups = $this->getJson('/api/tags?tags=koncert,folklor&only_used=1')->assertOk()->json('data');

        $this->assertSame(
            ['folklor' => 1, 'koncert' => 1],
            collect($groups)->pluck('tags')->flatten(1)->pluck('events_count', 'slug')->sortKeys()->all(),
        );
    }
}
