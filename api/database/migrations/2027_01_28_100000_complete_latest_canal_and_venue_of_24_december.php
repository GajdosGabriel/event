<?php

use App\Enums\FileType;
use App\Enums\ModelStatus;
use App\Models\Canal;
use App\Models\Event;
use App\Models\File;
use App\Models\Venue;
use App\Services\SystemLog\Recorder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Najnovšie organizátorské kanály a miesta k 26. 12. 2026:
 *
 * - Kanál #2037 „Rímskokatolícka farnosť sv. Egídia" (Bardejov) je duplicita
 *   existujúceho kanála #1488, ale má iného vlastníka v `canal_user`
 *   (`user_id=17`, self-registrácia) než #1488 (`user_id=1`, import), preto sa
 *   automaticky nezlučuje; #1488 dostane fotku Baziliky sv. Egídia z Wikimedia
 *   Commons.
 * - Kanál #2036 „Prefektúra pápežského domu" dostane HTTPS odkaz na oficiálny
 *   portál, trojodsekový popis a fotku fasády Apoštolského paláca z Commons.
 * - Miesto #1199 „Pečie celé Slovensko" je chybný záznam z importu (rovnaký ako
 *   už zmazané #759) — jeho archivované podujatie #12061 („Kde: celé Slovensko")
 *   sa presunie na miesto #12 („Celé Slovensko") a #1199 sa archivuje a zmaže.
 * - Miesto #1197 „Kostol sv. Kataríny Alexandrijskej" (Šarišské Dravce) už má
 *   adresu, kontakty aj fotku (#12759); jeho jedno-odsekový popis sa rozšíri na
 *   overené tri odseky.
 *
 * Osobné kanály používateľov (#2038 – #2041) sa nemenia. Miesto #1198
 * („Bazilika svätého Petra. Na slávnosť...") je už soft-deleted (duplicita
 * miesta #1050).
 */
return new class extends Migration
{
    private const SOURCE = 'migration:2027_01_28_canal_venue_photo';

    private const CLOSING = 'Podrobnosti nájdete vždy v detaile podujatia.';

    private const OTHERS = 'Na mieste sa konajú podujatia rôznych organizátorov. Aktuálny program nájdete v zozname podujatí tohto miesta. Čas a vstup si overte vždy v detaile podujatia.';

    /** @var array<int, array<string, mixed>> */
    private const CANALS = [
        2036 => [
            'name' => 'Prefektúra pápežského domu',
            'fix' => [
                'website' => ['http://eventi.pontificalisdomus.va', 'https://eventi.pontificalisdomus.va'],
            ],
            'body' => [
                'Prefektúra pápežského domu (Prefettura della Casa Pontificia) je úrad Rímskej kúrie sídliaci v Apoštolskom paláci vo Vatikáne. Zabezpečuje organizáciu pápežských audiencií, liturgických slávení s účasťou pápeža a oficiálnych návštev hláv štátov a delegácií.',
                'Prostredníctvom oficiálneho portálu eventi.pontificalisdomus.va spravuje bezplatné vstupenky na generálne audiencie a vybrané slávenia so Svätým Otcom. Kontakt na úrad je ordinanze@pontificalisdomus.va alebo +39 06 6988 3114.',
                'Kanál je určený pútnikom a návštevníkom Vatikánu. Sledovaním budete vedieť o nadchádzajúcich audienciách a sláveniach. '.self::CLOSING,
            ],
        ],
    ];

    /** @var array<int, array<string, mixed>> */
    private const VENUES = [
        1197 => [
            'name' => 'Kostol sv. Kataríny Alexandrijskej',
            'body' => [
                'Rímskokatolícky farský Kostol sv. Kataríny Alexandrijskej stojí v obci Šarišské Dravce v okrese Sabinov. Pôvodne gotická stavba pochádza zo 14. storočia; v roku 1622 prešla renesančnou úpravou s prístavbou veže a po roku 1753 bola barokovo prestavaná.',
                'V interiéri sa v presbytériu zachovala pôvodná gotická rebrová klenba. Hlavný oltár s obrazom sv. Kataríny Alexandrijskej od K. Voluckého z roku 1779 dopĺňajú rokokové plastiky sv. Floriána a sv. Jána Nepomuckého, rokoková kazateľnica a drevená krstiteľnica.',
                self::OTHERS,
            ],
        ],
    ];

    /** Podujatie => [názov, z miesta, na miesto, názov cieľa]. */
    private const EVENT_MOVES = [
        12061 => ['PRIKÁZANÁ SLÁVNOSŤ: Narodenie Pána', 1199, 12, 'Celé Slovensko'],
    ];

    /** Kľúč (c = kanál, v = miesto) => [názov, súbor, názov na Commons, autor, licencia, odkaz na licenciu]. */
    private const PHOTOS = [
        'c1488' => [
            'Rímskokatolícka farnosť sv. Egídia',
            'bardejov-bazilika-sv-egidia.jpg',
            'Bardejov, bazilika sv. Egídia (1).JPG',
            'palickap',
            'CC BY-SA 4.0',
            'https://creativecommons.org/licenses/by-sa/4.0',
        ],
        'c2036' => [
            'Prefektúra pápežského domu',
            'vatikan-apostolsky-palac.jpg',
            'Apostolic Palace Facade.JPG',
            'Christoph Wagener',
            'CC BY-SA 3.0',
            'https://creativecommons.org/licenses/by-sa/3.0',
        ],
    ];

    public function up(): void
    {
        $this->completeCanals();
        $this->completeVenues();
        $this->moveEvents();
        $this->retireErroneousVenue();
        $this->attachPhotos();
    }

    private function completeCanals(): void
    {
        foreach (self::CANALS as $id => $data) {
            $canal = Canal::query()->find($id);

            if (! $canal || $canal->claimed_at !== null || $canal->merged_into_id !== null || $canal->name !== $data['name']) {
                continue;
            }

            $this->apply($canal, $data, 'canals', 'Kanál');
        }
    }

    private function completeVenues(): void
    {
        foreach (self::VENUES as $id => $data) {
            $venue = Venue::query()->find($id);

            if (! $venue || $venue->status === ModelStatus::Archived || $venue->name !== $data['name']) {
                continue;
            }

            $this->apply($venue, $data, 'venues', 'Miesto');
        }
    }

    /** @param  array<string, mixed>  $data */
    private function apply(Model $model, array $data, string $channel, string $label): void
    {
        $changes = [];

        foreach ($data['fix'] ?? [] as $field => [$wrong, $right]) {
            if ((string) $model->$field === (string) $wrong) {
                $changes[$field] = $right;
            }
        }

        if (isset($data['body']) && substr_count((string) $model->body, '<p') !== 3) {
            $changes['body'] = implode('', array_map(fn (string $p) => '<p>'.e($p).'</p>', $data['body']));
        }

        $changes = array_filter($changes, fn ($value, $field) => $value != $model->$field, ARRAY_FILTER_USE_BOTH);

        if ($changes === []) {
            return;
        }

        $model->forceFill($changes)->save();
        Recorder::info(
            $channel,
            'profile_described',
            "{$label} {$model->name}: doplnené ".implode(', ', array_keys($changes)),
            status: 'ok',
            subject: $model,
            context: ['fields' => array_keys($changes)],
        );
    }

    private function moveEvents(): void
    {
        foreach (self::EVENT_MOVES as $eventId => [$name, $fromId, $toId, $venueName]) {
            $event = Event::query()->find($eventId);
            $venue = Venue::query()->find($toId);

            if (! $event || $event->name !== $name || (int) $event->venue_id !== $fromId || $venue?->name !== $venueName) {
                continue;
            }

            $event->forceFill(['venue_id' => $toId])->save();

            if ($event->canal_id !== null) {
                DB::table('canal_venue')->insertOrIgnore([
                    'canal_id' => $event->canal_id,
                    'venue_id' => $toId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            Recorder::info(
                'venues',
                'events_moved',
                "Podujatie #{$eventId} presunuté z miesta #{$fromId} na #{$toId}",
                status: 'ok',
                subject: $venue,
                context: ['events' => [$eventId], 'moved' => 1],
            );
        }
    }

    private function retireErroneousVenue(): void
    {
        $venue = Venue::query()->find(1199);

        if (! $venue || $venue->name !== 'Pečie celé Slovensko') {
            return;
        }

        if (Event::withTrashed()->where('venue_id', 1199)->exists()) {
            return;
        }

        $venue->forceFill(['status' => ModelStatus::Archived])->save();
        $venue->delete();

        Recorder::info(
            'venues',
            'venue_retired',
            'Chybné miesto #1199 (Pečie celé Slovensko) archivované a zmazané.',
            status: 'ok',
            subject: $venue,
        );
    }

    private function attachPhotos(): void
    {
        if (! Schema::hasTable('files')) {
            return;
        }

        foreach (self::PHOTOS as $key => [$name, $file, $title, $author, $license, $licenseUrl]) {
            $model = Canal::query()->find((int) substr($key, 1));

            if (! $model || $model->name !== $name || $this->hasImage($model)
                || $model->claimed_at !== null || $model->merged_into_id !== null) {
                continue;
            }

            $path = __DIR__.'/assets/canal-venue-photos/'.$file;
            if (! is_file($path)) {
                continue;
            }

            try {
                $model->addFiles(
                    files: new UploadedFile($path, $file, 'image/jpeg', null, true),
                    type: FileType::IMAGE,
                    makePrimary: true,
                    meta: [
                        'source' => self::SOURCE,
                        'origin' => 'wikimedia_commons',
                        'commons_title' => 'File:'.$title,
                        'commons_page' => 'https://commons.wikimedia.org/wiki/File:'.rawurlencode(str_replace(' ', '_', $title)),
                        'author' => $author,
                        'license' => $license,
                        'license_url' => $licenseUrl,
                    ],
                );
            } catch (Throwable $e) {
                Recorder::warning(
                    'files',
                    'photo_skipped',
                    "Fotka {$file} pre {$key} sa nenahrala",
                    subject: $model,
                    context: ['error' => mb_substr($e->getMessage(), 0, 250)],
                );
            }
        }
    }

    private function hasImage(Model $model): bool
    {
        return File::query()
            ->where('fileable_type', $model->getMorphClass())
            ->where('fileable_id', $model->getKey())
            ->where('type', FileType::IMAGE->value)
            ->exists();
    }

    public function down(): void
    {
        if (! Schema::hasTable('files')) {
            return;
        }

        File::query()
            ->where('meta->source', self::SOURCE)
            ->get()
            ->each(fn (File $file) => $file->delete());
    }
};
