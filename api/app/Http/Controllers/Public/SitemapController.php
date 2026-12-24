<?php

namespace App\Http\Controllers\Public;

use App\Enums\ModelStatus;
use App\Http\Controllers\Controller;
use App\Models\Canal;
use App\Models\Event;
use App\Models\Municipality;
use App\Models\Person;
use App\Models\Tag;
use App\Models\Venue;
use App\Support\EventTimeframe;
use App\Support\PublicUrl;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * `sitemap.xml` pre verejnú časť portálu.
 *
 * Jeden súbor, nie index s podsitemapami: aj so všetkými obcami a štítkami
 * ide o tisícky adries, teda hlboko pod limitom 50 000 URL, a nasadenie tak
 * potrebuje jediné pravidlo v `.htaccess`.
 *
 * Skončené podujatia v mape sú zámerne. Ich detail ostáva na svojej adrese
 * (`ModelStatus::publiclyReadableValues()` púšťa aj archivované), takže vracia
 * 200 — a stránka, ktorá vracia 200 a má z portálu odkaz, do mapy patrí. Bez
 * nej Google minuloročné akcie časom vyhodí z indexu, hoci na ne stále vedú
 * odkazy z e-mailov, zo sociálnych sietí aj z cudzích webov. Sú len nižšou
 * prioritou než to, čo ešte len bude.
 */
class SitemapController extends Controller
{
    private const CACHE_SECONDS = 21600;

    /**
     * Strop pre archív. Limit sitemapy je 50 000 URL; oddelením do vlastného
     * súboru `sitemap-archive.xml` ostáva hlavná mapa malá a rýchla.
     */
    private const PAST_LIMIT = 5000;

    public function __invoke(): Response
    {
        $xml = Cache::remember('sitemap.xml', self::CACHE_SECONDS, fn () => $this->buildIndex());

        return $this->xmlResponse($xml);
    }

    public function main(): Response
    {
        $xml = Cache::remember('sitemap-main.xml', self::CACHE_SECONDS, fn () => $this->buildMain());

        return $this->xmlResponse($xml);
    }

    public function archive(): Response
    {
        $xml = Cache::remember('sitemap-archive.xml', self::CACHE_SECONDS, fn () => $this->buildArchive());

        return $this->xmlResponse($xml);
    }

    private function xmlResponse(string $xml): Response
    {
        return response($xml, 200)
            ->header('Content-Type', 'application/xml; charset=utf-8')
            ->header('Cache-Control', 'public, max-age='.self::CACHE_SECONDS)
            ->header('X-Robots-Tag', 'noindex');
    }

    private function buildIndex(): string
    {
        $base = rtrim(PublicUrl::home(), '/');
        $entries = collect([
            $base.'/sitemap-main.xml',
            $base.'/sitemap-archive.xml',
        ])->map(fn (string $loc) => '  <sitemap>'."\n"
            .'    <loc>'.htmlspecialchars($loc, ENT_XML1).'</loc>'."\n"
            .'  </sitemap>');

        return '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n"
            .$entries->implode("\n")."\n"
            .'</sitemapindex>'."\n";
    }

    private function buildMain(): string
    {
        $urls = collect()
            ->push($this->url(PublicUrl::home(), null, 'hourly', '1.0'))
            ->push($this->url(PublicUrl::events(), null, 'hourly', '1.0'))
            ->push($this->url(PublicUrl::thisWeekend(), null, 'daily', '0.9'))
            ->push($this->url(PublicUrl::archive(), null, 'daily', '0.5'))
            ->push($this->url(PublicUrl::forOrganizers(), null, 'monthly', '0.6'))
            ->merge($this->events())
            ->merge($this->municipalities())
            ->merge($this->tags())
            ->merge($this->venues())
            ->merge($this->canals())
            ->merge($this->persons());

        return '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n"
            .$urls->implode("\n")."\n"
            .'</urlset>'."\n";
    }

    private function buildArchive(): string
    {
        $urls = $this->pastEvents();

        return '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n"
            .$urls->implode("\n")."\n"
            .'</urlset>'."\n";
    }

    /**
     * @return Collection<int, string>
     */
    private function events()
    {
        return $this->publishedUpcomingEvents()
            ->orderBy('start_at')
            ->get(['events.id', 'events.slug', 'events.name', 'events.updated_at'])
            ->map(fn (Event $event) => $this->url(
                PublicUrl::event($event),
                $event->updated_at,
                'daily',
                '0.8',
            ));
    }

    /**
     * Archív. `changefreq` je `yearly` a priorita nízka — obsah sa už nemení
     * a robot nemá dôvod chodiť si po neho častejšie než po to, čo sa deje.
     *
     * @return Collection<int, string>
     */
    private function pastEvents()
    {
        return EventTimeframe::past(Event::query()->regular(), 'events')
            ->whereIn('events.status', ModelStatus::publiclyReadableValues())
            ->orderByDesc('events.start_at')
            ->limit(self::PAST_LIMIT)
            ->get(['events.id', 'events.slug', 'events.name', 'events.updated_at'])
            ->map(fn (Event $event) => $this->url(
                PublicUrl::event($event),
                $event->updated_at,
                'yearly',
                '0.3',
            ));
    }

    /**
     * Len obce, ktoré naozaj majú čo ukázať — landing bez podujatí je pre
     * vyhľadávač prázdna stránka a stiahne dole hodnotenie zvyšku portálu.
     *
     * @return Collection<int, string>
     */
    private function municipalities()
    {
        $ids = $this->publishedUpcomingEvents()
            ->join('venues', 'venues.id', '=', 'events.venue_id')
            ->distinct()
            ->pluck('venues.village_id')
            ->filter();

        return Municipality::query()
            ->whereIn('id', $ids)
            ->whereNotNull('slug')
            ->orderBy('shortname')
            ->get()
            ->map(fn (Municipality $municipality) => $this->url(
                PublicUrl::municipality($municipality),
                null,
                'daily',
                '0.7',
            ));
    }

    /**
     * @return Collection<int, string>
     */
    private function tags()
    {
        $ids = $this->publishedUpcomingEvents()
            ->join('event_tag', 'event_tag.event_id', '=', 'events.id')
            ->distinct()
            ->pluck('event_tag.tag_id');

        return Tag::query()
            ->whereIn('id', $ids)
            ->orderBy('name')
            ->get()
            ->map(fn (Tag $tag) => $this->url(PublicUrl::tag($tag), null, 'daily', '0.6'));
    }

    /**
     * @return Collection<int, string>
     */
    private function venues()
    {
        return Venue::query()
            ->where('status', ModelStatus::Published->value)
            ->orderBy('id')
            ->get(['id', 'name', 'slug', 'updated_at'])
            ->map(fn (Venue $venue) => $this->url(PublicUrl::venue($venue), $venue->updated_at, 'weekly', '0.5'));
    }

    /**
     * @return Collection<int, string>
     */
    private function canals()
    {
        return Canal::query()
            ->where('status', ModelStatus::Published->value)
            ->orderBy('id')
            ->get(['id', 'name', 'slug', 'updated_at'])
            ->map(fn (Canal $canal) => $this->url(PublicUrl::canal($canal), $canal->updated_at, 'weekly', '0.5'));
    }

    /** Len osoby z katalógu — jednorazová neoverená zmienka sa neindexuje. */
    private function persons()
    {
        return Person::query()->listed()->orderBy('id')->get(['id', 'slug', 'updated_at'])
            ->map(fn (Person $person) => $this->url(PublicUrl::person($person), $person->updated_at, 'weekly', '0.4'))
            ->whenNotEmpty(fn ($urls) => $urls->prepend($this->url(PublicUrl::persons(), null, 'daily', '0.6')));
    }

    /**
     * Publikované podujatia, ktoré ešte neskončili — rovnaké okno, aké používa
     * verejný výpis, aby sitemap a portál hovorili to isté.
     */
    private function publishedUpcomingEvents(): Builder
    {
        return EventTimeframe::upcoming(Event::query()->regular(), 'events')
            ->where('events.status', ModelStatus::Published->value);
    }

    private function url(string $location, ?CarbonInterface $lastModified, string $changeFrequency, string $priority): string
    {
        $lastModifiedTag = $lastModified
            ? '    <lastmod>'.$lastModified->toAtomString().'</lastmod>'."\n"
            : '';

        return '  <url>'."\n"
            .'    <loc>'.htmlspecialchars($location, ENT_XML1).'</loc>'."\n"
            .$lastModifiedTag
            .'    <changefreq>'.$changeFrequency.'</changefreq>'."\n"
            .'    <priority>'.$priority.'</priority>'."\n"
            .'  </url>';
    }
}
