<?php

namespace App\Services\Questions;

use App\Enums\FileType;
use App\Enums\ViewSource;
use App\Models\Event;
use App\Models\File;
use App\Models\QuestionBoard;
use App\Support\BoardToken;
use App\Support\EventDateRange;
use App\Support\PublicUrl;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Poskladá obsah snímky z nástenky — preloží a naformátuje všetko, čo
 * SlideRenderer už len kreslí.
 */
class SlideComposer
{
    public function compose(QuestionBoard $board): SlideContent
    {
        $event = $board->event();
        $isWorkshop = $board->targetType() === 'workshop';
        $canal = $event?->canal;

        $url = PublicUrl::questionBoard($board->token);

        return new SlideContent(
            eyebrow: __('questions.slide.eyebrow'),
            title: (string) $board->title(),
            // Pri workshope patrí názov podujatia pod nadpis; pri nástenke
            // celého podujatia by sa tam meno zopakovalo, tak tam ide organizátor.
            subtitle: $isWorkshop ? $event?->name : $canal?->name,
            when: $this->whenLabel($event?->start_at, $event?->end_at),
            where: $this->whereLabel($event),
            organizer: $canal?->name,
            // Na plátne stojí adresa bez schémy a s pomlčkou v kóde —
            // `A7K2M-9QXBF` sa prepisuje o poznanie spoľahlivejšie než
            // jedenásť znakov v jednom kuse. Pomlčku BoardToken::normalize()
            // pri príchode zahodí, takže adresa naozaj funguje tak, ako je
            // napísaná, a nemusí sa vedľa nej tlačiť ešte samostatný kód.
            url: preg_replace('#^https?://#', '', PublicUrl::questionBoard(BoardToken::forDisplay($board->token))) ?? $url,
            qrUrl: $url,
            cta: __('questions.slide.cta'),
            photo: $this->photoBytes($event, $canal),
        );
    }

    /**
     * Pozvánka na akciu — tá istá snímka, len QR vedie na akciu, nie na
     * nástenku otázok. Kreslí ju ten istý SlideRenderer, takže pozvánka
     * a snímka otázok vyzerajú ako jedna rodina.
     *
     * Adresa pod QR je krátka (`tixio.eu/akcie/42`) a bez kotvy — prepisuje sa
     * rukou a kotva `#registracia` by v nej len mätla. Kotvu nesie iba QR.
     */
    public function composeInvite(Event $event): SlideContent
    {
        $event->loadMissing(['canal', 'venue.municipality']);
        $canal = $event->getRelation('canal');

        $place = $event->getRelation('venue')?->name;
        $town = $event->municipality?->shortname;
        $where = implode(', ', array_unique(array_filter([$place, $town])));
        $reservable = $event->isReservable();

        $short = PublicUrl::absolute(PublicUrl::EVENTS.'/'.$event->id);

        return new SlideContent(
            eyebrow: __('events.invite.eyebrow'),
            title: (string) $event->name,
            subtitle: $canal?->name,
            when: $this->whenLabel($event->start_at, $event->end_at),
            where: $where !== '' ? $where : null,
            organizer: $canal?->name,
            url: preg_replace('#^https?://#', '', $short) ?? $short,
            qrUrl: PublicUrl::eventInvite($event, ViewSource::Invite),
            cta: __($reservable ? 'events.invite.cta_signup' : 'events.invite.cta_info'),
            photo: $this->photoBytes($event, $canal),
        );
    }

    /**
     * „Streda 17. 8. 2026, 18:00 – 21:00". Názov dňa aj mesiaca berie Carbon
     * z aktuálneho jazyka — ten nastavuje SetLocale z hlavičky, prípadne
     * parameter `?lang=` na sťahovacej adrese.
     */
    private function whenLabel(?Carbon $start, ?Carbon $end): ?string
    {
        if ($start === null) {
            return null;
        }

        Carbon::setLocale(app()->getLocale());

        $localStart = EventDateRange::toLocal($start);
        $localEnd = EventDateRange::toLocal($end);

        if ($localStart === null) {
            return null;
        }

        if ($localEnd !== null && EventDateRange::isAllDay($localStart, $localEnd)) {
            $lastDay = $localEnd->format('H:i') === '00:00' ? $localEnd->copy()->subMinute() : $localEnd;
            $label = ucfirst($localStart->translatedFormat('l j. n. Y'));

            return $localStart->isSameDay($lastDay)
                ? $label
                : $label.' – '.$lastDay->translatedFormat('j. n. Y');
        }

        $label = ucfirst($localStart->translatedFormat('l j. n. Y, H:i'));

        if ($localEnd === null) {
            return $label;
        }

        return $localStart->isSameDay($localEnd)
            ? $label.' – '.$localEnd->format('H:i')
            : $label.' – '.$localEnd->translatedFormat('j. n. Y, H:i');
    }

    private function whereLabel(?Model $event): ?string
    {
        if ($event === null) {
            return null;
        }

        $parts = array_filter([
            $event->venue?->name,
            $event->municipality?->shortname,
        ]);

        return $parts === [] ? null : implode(', ', $parts);
    }

    /**
     * Bajty fotky na pozadie a do odznaku. Prednosť má vlastný obrázok
     * podujatia, potom obrázok kanála.
     *
     * Číta sa varianta `large` (dlhšia strana 1280 px), nikdy originál: ten
     * môže mať 4000×3000 a v pamäti by to bolo takmer 50 MB. Predvolené
     * obrázky v `public/images/*.svg` sa sem nedostanú vôbec — GD SVG nečíta
     * a snímka na ich mieste kreslí monogram.
     */
    private function photoBytes(?Model $event, ?Model $canal): ?string
    {
        foreach ([$event, $canal] as $owner) {
            if ($owner === null) {
                continue;
            }

            $bytes = $this->primaryImageBytes($owner);

            if ($bytes !== null) {
                return $bytes;
            }
        }

        return null;
    }

    private function primaryImageBytes(Model $owner): ?string
    {
        /** @var File|null $file */
        $file = $owner->files()
            ->where('type', FileType::IMAGE->value)
            ->where('is_primary', true)
            ->first();

        if ($file === null) {
            return null;
        }

        $path = $file->large ?: $file->path;

        if (! is_string($path) || $path === '') {
            return null;
        }

        try {
            $disk = Storage::disk((string) ($file->disk ?? config('filesystems.default', 'public')));

            return $disk->exists($path) ? $disk->get($path) : null;
        } catch (\Throwable) {
            // Nedostupné úložisko nesmie zhodiť snímku — bez fotky sa vykreslí
            // monogram a organizátor si toho ani nemusí všimnúť.
            return null;
        }
    }
}
