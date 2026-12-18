<?php

namespace Database\Factories;

use App\Enums\ModelStatus; // Pridaný import
use App\Models\Canal;
use App\Models\Event;
use App\Models\Municipality;
use App\Models\User;
use App\Models\Venue;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class EventFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Event::class; // Presunuté sem

    public function configure(): static
    {
        return $this->afterMaking(function (Event $event) {
            $this->syncLocationFields($event);
        });
    }

    /**
     * Vygeneruje dátum s minútami 00 alebo 30.
     */
    private function halfHourDate($from = '-1 year', $to = '+1 year'): \DateTime
    {
        $dt = $this->faker->dateTimeBetween($from, $to);
        $minute = $this->faker->randomElement([0, 30]);

        return $dt->setTime((int) $dt->format('H'), $minute);
    }

    private function registrationDeadlineFor(\DateTimeInterface $startAt): \DateTime
    {
        $start = Carbon::instance($startAt instanceof \DateTime ? clone $startAt : new \DateTime($startAt->format('c')));
        $deadlineFrom = $start->copy()->subDay();
        $deadlineTo = $start->copy()->subHours(5);

        return $this->faker->dateTimeBetween($deadlineFrom, $deadlineTo);
    }

    /**
     * Zosúladí kanál a miesto tak, aby patrili k sebe.
     *
     * Poradie je zámerné: keď volajúci určí `venue_id`, kanál sa dopočíta
     * z miesta; inak sa miesto hľadá v kanáli. `definition()` preto miesto
     * sama nenastavuje — inak by tu vždy vyhrala jej náhodná dvojica
     * a `Event::factory()->create(['canal_id' => $x])` by ticho vyrobilo
     * podujatie v cudzom kanáli.
     */
    private function syncLocationFields(Event $event): void
    {
        if ($event->venue_id) {
            $venue = Venue::query()->find($event->venue_id);

            if ($venue) {
                $event->canal_id = (int) $venue->canal_id;

                return;
            }
        }

        $canalId = (int) ($event->canal_id ?: (Canal::query()->inRandomOrder()->value('id') ?? Canal::factory()->create()->id));

        $venue = Venue::query()
            ->whereHas('canals', fn ($query) => $query->where('canals.id', $canalId))
            ->inRandomOrder()
            ->first();

        if (! $venue) {
            $venue = Venue::factory()->create([
                'canal_id' => $canalId,
                'village_id' => (int) (Municipality::query()->inRandomOrder()->value('id') ?? 4209),
            ]);
        }

        $event->canal_id = $canalId;
        $event->venue_id = (int) $venue->id;
    }

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = $this->faker->randomElement([
            'Tímový building',
            'Firemný workshop',
            'Stratégia rozvoja',
            'Tréning komunikácie',
            'Manažérsky seminár',
            'Motivačný program',
            'Kreatívne myslenie',
            'Leaderšip tréning',
        ]);

        $published = $this->faker->dateTimeBetween('-1 year', '+1 year');
        $startAt = $this->halfHourDate('-1 year', '+1 year');
        $canal = Canal::query()->inRandomOrder()->first() ?? Canal::factory()->create();

        return [
            'name' => $name, // Zmenené z $this->faker->sentence(3) na $name
            'slug' => Str::slug($name),
            'body' => $this->faker->paragraph(5),
            'published_at' => $published,
            'start_at' => $startAt,
            'end_at' => function (array $attributes) {
                $start = Carbon::parse($attributes['start_at']);

                return $this->faker->dateTimeBetween(
                    $start,
                    $start->copy()->addYear()
                );
            },
            'registration_deadline_at' => $this->registrationDeadlineFor($startAt),
            // Stav sa nelosuje. Náhodný ModelStatus znamená, že test, ktorý
            // podujatie ide upraviť, publikovať alebo zmazať, prejde len pri
            // niektorých zo siedmich losov — a CI padá raz za čas na inom teste.
            // Kto konkrétny stav potrebuje, vypýta si ho (`active()`, alebo
            // `create(['status' => ...])`).
            'status' => ModelStatus::Draft->value,
            'website' => $this->faker->url,
            'email' => $this->faker->optional()->safeEmail(),
            'phone' => $this->faker->optional()->phoneNumber(),
            // `venue_id` sa dopĺňa až v afterMaking (syncLocationFields), aby
            // prípadný `canal_id` od volajúceho určil miesto, nie naopak.
            'canal_id' => (int) $canal->id,
            'user_id' => User::inRandomOrder()->value('id'),
        ];
    }

    public function past(): self
    {
        return $this->state(function (array $attributes) {
            $startAt = $this->halfHourDate('-1 year', '-1 day');
            $start = Carbon::instance(clone $startAt);

            return [
                'start_at' => $startAt,
                'end_at' => $this->faker->dateTimeBetween($start->copy()->addHour(), 'now'),
                'published_at' => $this->faker->dateTimeBetween('-1 year', '-1 day'),
                'registration_deadline_at' => $this->registrationDeadlineFor($startAt),
            ];
        });
    }

    /**
     * Posúva len termín — stav si `status` neurčuje, ten patrí volajúcemu.
     * Predtým tu bol náhodný ModelStatus, čo z každého testu nad verejným
     * výpisom robilo lotériu.
     */
    public function future(): self
    {
        return $this->state(function (array $attributes) {
            $startAt = $this->halfHourDate('+1 day', '+1 year');
            $start = Carbon::instance(clone $startAt);

            return [
                'start_at' => $startAt,
                'end_at' => $this->faker->dateTimeBetween($start->copy()->addHour(), $start->copy()->addYear()),
                'published_at' => $this->faker->dateTimeBetween('-1 year', 'now'),
                'registration_deadline_at' => $this->registrationDeadlineFor($startAt),
            ];
        });
    }

    /**
     * Podujatie tak, ako ho vidí verejnosť — publikované a ešte neskončené.
     * Presne to, čo filtruje EloquentEventRepository::publicIndexQuery().
     */
    public function active(): self
    {
        return $this->state(function (array $attributes) {
            $startAt = now()->subWeek();

            return [
                'status' => ModelStatus::Published->value,
                'published_at' => now()->subMonth(),
                'start_at' => $startAt,
                'end_at' => now()->addWeek(),
                'registration_deadline_at' => $this->registrationDeadlineFor($startAt),
            ];
        });
    }
}
