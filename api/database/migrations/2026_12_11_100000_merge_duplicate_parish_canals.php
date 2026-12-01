<?php

use App\Models\Canal;
use App\Models\Event;
use App\Services\Resources\ResourceMerger;
use App\Services\SystemLog\Recorder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Kanály tej istej farnosti či organizácie pod rôznym zápisom (kontrola
 * 1. 12. 2026): „Farnosť Terchová" a „Farnosť v Terchovej", „Farský úrad vo
 * Višňovom", farnosť pomenovaná raz podľa obce a raz podľa patrocínia…
 * Každá skupina je overená podľa obce a obsahu podujatí (rovnaký kostol,
 * pútnické miesto, každoročná akcia) alebo spoločného webu a e-mailu.
 *
 * Nezlučuje sa: filiálka s farnosťou (Dubovce #696/#894), spoločný organizátor
 * (#1885 Saleziáni a Farnosť Vajnory), dve farnosti jedného mesta alebo
 * neoverená dvojica (Spišská Nová Ves #303/#1357, Karlova Ves #382/#478,
 * #667 Saletíni), rehoľa či inštitúcia s farnosťou a nadriadená s podriadenou.
 *
 * Koncert v Šaštíne #1615 bol omylom v kanáli farnosti v Záhradnom (rovnaké
 * patrocínium) — patrí farnosti v Šaštíne #1271.
 *
 * Všetko sa robí len vtedy, keď záznamy ešte sedia ID aj názvom; prevzatý
 * kanál sa nemení.
 */
return new class extends Migration
{
    /** Zdroj => [cieľ, názov zdroja, názov cieľa]. */
    private const CANAL_MERGES = [
        1201 => [163, 'Farský úrad vo Višňovom', 'Farnosť Višňové'],
        682 => [607, 'Farnosť Sedembolestnej Panny Márie', 'Farnosť Záhradné'],
        619 => [43, 'Farnosť v Novej Vsi nad Žitavou', 'Farnosť Nová Ves nad Žitavou – Slepčany'],
        1798 => [43, 'Farský úrad Nová Ves nad Žitavou', 'Farnosť Nová Ves nad Žitavou – Slepčany'],
        252 => [234, 'Farnosť v Terchovej', 'Farnosť Terchová'],
        369 => [685, 'Farnosť sv. Košických mučeníkov', 'Farnosť Fričovce'],
        1210 => [1189, 'Farnosť Ružencovej Panny Márie', 'farnosť Obišovce'],
        1048 => [725, 'Farnosť vo Vajnoroch', 'Farnosť Bratislava-Vajnory'],
        1354 => [1608, 'CZ ECAV Dúbravka', 'CZ ECAV Bratislava-Dúbravka'],
        827 => [1302, 'CZ Modra', 'CZ ECAV Modra'],
        599 => [46, 'Rímskokatolícka farnosť v Nadliciach', 'Farnosť Nadlice'],
        31 => [46, 'Farský úrad v Nadliciach', 'Farnosť Nadlice'],
        702 => [275, 'Farský úrad Litava', 'Farnosť Litava'],
        116 => [328, 'Gréckokatolícka farnosť Sabinov', 'Gréckokatolícka cirkev v Sabinove'],
        1257 => [266, 'Rímskokatolícka Cirkev, farnosť svätej Kataríny Alexandrijskej', 'Rímskokatolícky farský úrad v Topoľčiankach'],
        323 => [979, 'Farský úrad v Bánove', 'Farnosť Bánov'],
        1405 => [979, 'Farnosť sv. Michala Archanjela', 'Farnosť Bánov'],
        1569 => [443, 'Trstínska farnosť', 'Farnosť Trstín'],
        1416 => [551, 'Farnosť sv. Martina z Tours', 'Farnosť Bošany'],
        1409 => [641, 'Farský úrad v Močenku', 'farnosť Močenok'],
        1811 => [641, 'Rímskokatolícky farský úrad sv. Klimenta Močenok', 'farnosť Močenok'],
        1229 => [649, 'Farnosť svätej Anny', 'Farnosť Lehota'],
        1495 => [649, 'Farnosť sv. Anny v Lehote', 'Farnosť Lehota'],
        1810 => [649, 'Rímskokatolícky farský úrad v Lehote pri Nitre', 'Farnosť Lehota'],
        1250 => [655, 'farár v Skalke nad Váhom Štefan Bučo', 'Rímskokatolícka farnosť Skalka nad Váhom'],
        1317 => [1073, 'Farský úrad v Rajeckých Tepliciach', 'Farnosť Rajecké Teplice'],
        1083 => [1200, 'Farský Topoľcany', 'Rímskokatolícka farnosť Topoľčany'],
        773 => [695, 'Farnosť Saletíni', 'Farnosť Považská Bystrica-Rozkvet (Saletíni)'],
        816 => [921, 'Farnosť Obetovania Pána', 'farský úrad Slovenská Ves'],
        1156 => [726, 'farské spoločenstvo', 'Farnosť Kežmarok'],
        1785 => [726, 'Rímskokatolícky úrad v Kežmarku', 'Farnosť Kežmarok'],
        1613 => [1833, 'Farnosť Dobrého pastiera', 'Farnosť Dobrého pastiera Žilina - Solinky'],
        1790 => [1833, 'Žilinská Farnosť Dobrého pastiera', 'Farnosť Dobrého pastiera Žilina - Solinky'],
        956 => [1700, 'farnosť Devín', 'Rímskokatolícky farský úrad v Bratislave – Devíne'],
        1804 => [279, 'levočská farnosť', 'Farnosť Levoča'],
        540 => [585, 'Farnosť sv. Alžbety', 'Farnosť Košice – Dóm'],
        1157 => [585, 'Farnosť svätej Alžbety', 'Farnosť Košice – Dóm'],
        1207 => [146, 'Farnosť svätého Mikuláša', 'Rímskokatolícka farnosť sv. Mikuláša'],
        678 => [749, 'Farnosť Nanebovzatia Panny Márie', 'Farnosť Brezno'],
        1469 => [545, 'Rímskokatolícka farnosť Poprad-mesto', 'Rímskokatolícka farnosť Poprad'],
        1077 => [1562, 'Farnosť Kalvária', 'Bratia Dominikáni – farnosť Bratislava Kalvária'],
        341 => [1562, 'Farnosť Panny Márie Snežnej', 'Bratia Dominikáni – farnosť Bratislava Kalvária'],
        987 => [1016, 'Oratórium sv. Filipa Nériho pri Farnosti Sv. rodiny v Petržalke', 'Oratórium sv. Filipa Neriho pri Farnosti Svätej rodiny'],
        593 => [137, 'spoločenstvo Angelus', 'ANGELUS modlitbové spoločenstvo'],
        484 => [519, 'Laura, združenie mladých', 'Združenie mladých Laura'],
        1657 => [1752, 'Tím GPS', 'GPS tím'],
        109 => [1997, 'KBkouč - Mgr. Katarína Bujnová', 'KB kouč - Mgr. Katarína Bujnová'],
        282 => [441, 'Ordinariát OS a OZ SR', 'Ordinariát Ozbrojených síl a ozbrojených zborov SR'],
    ];

    /**
     * Podujatie => [názov, chybný kanál, jeho názov, správny kanál, jeho názov].
     */
    private const EVENT_MOVES = [
        1615 => ['V Šaštíne bude koncert na obnovu sochy Sedembolestnej Panny Márie',
            682, 'Farnosť Sedembolestnej Panny Márie', 1271, 'rímskokatolícka farnosť v Šaštíne'],
    ];

    /**
     * Cieľ mal len celomestskú obec, zlúčený zdroj presnú mestskú časť.
     * Kanál => [názov, zlúčený zdroj, stará obec, nová obec].
     */
    private const CANAL_DISTRICTS = [
        725 => ['Farnosť Bratislava-Vajnory', 1048, 242, 257],
        1608 => ['CZ ECAV Bratislava-Dúbravka', 1354, 242, 246],
    ];

    public function up(): void
    {
        // Pred zlúčením, kým je podujatie ešte v zdrojovom kanáli.
        $this->moveEvents();
        $this->mergeCanals();
        $this->refineDistricts();
    }

    private function moveEvents(): void
    {
        foreach (self::EVENT_MOVES as $eventId => [$name, $fromId, $fromName, $toId, $toName]) {
            $event = Event::query()->find($eventId);

            if (! $event || $event->name !== $name || (int) $event->canal_id !== $fromId
                || ! $this->openCanal($fromId, $fromName) || ! $this->openCanal($toId, $toName)) {
                continue;
            }

            $event->forceFill(['canal_id' => $toId])->save();
            Recorder::info('events', 'canal_corrected', "Podujatie {$event->name}: opravený kanál",
                status: 'ok', subject: $event, context: ['from' => $fromId, 'to' => $toId]);
        }
    }

    private function mergeCanals(): void
    {
        foreach (self::CANAL_MERGES as $sourceId => [$targetId, $sourceName, $targetName]) {
            $source = $this->openCanal($sourceId, $sourceName);
            $target = $this->openCanal($targetId, $targetName);

            if (! $source || ! $target) {
                continue;
            }

            try {
                // Zrušené slabšie väzby sa vrátia, ak zlúčenie zlyhá.
                DB::transaction(function () use ($sourceId, $targetId) {
                    $this->dropWeakerLinks($sourceId, $targetId);
                    app(ResourceMerger::class)->merge('canals', $sourceId, $targetId, null);
                });
            } catch (Throwable $e) {
                Recorder::warning('admin', 'resource.merge_skipped', "Zlúčenie kanála #{$sourceId} → #{$targetId} preskočené",
                    subject: $target, context: ['error' => mb_substr($e->getMessage(), 0, 250)]);
            }
        }
    }

    /**
     * Väzba zdroja na miesto, ktoré má cieľ rovnako silnú alebo silnejšiu, nič
     * nepridáva — merger by ju ale vyhodnotil ako konflikt (spoločenstvo
     * Angelus).
     */
    private function dropWeakerLinks(int $sourceId, int $targetId): void
    {
        $target = DB::table('canal_venue')->where('canal_id', $targetId)->get()->keyBy('venue_id');

        foreach (DB::table('canal_venue')->where('canal_id', $sourceId)->get() as $link) {
            $own = $target->get($link->venue_id);
            if ($own && (int) $own->is_owner >= (int) $link->is_owner
                && ($own->status === $link->status || $own->status === 'published')) {
                DB::table('canal_venue')->where('canal_id', $sourceId)->where('venue_id', $link->venue_id)->delete();
            }
        }
    }

    private function refineDistricts(): void
    {
        foreach (self::CANAL_DISTRICTS as $id => [$name, $sourceId, $old, $new]) {
            $canal = $this->openCanal($id, $name);
            $source = Canal::withTrashed()->find($sourceId);

            if (! $canal || ! $source || (int) $source->merged_into_id !== $id
                || (int) $canal->municipality_id !== $old || (int) $source->municipality_id !== $new
                || $canal->coordinates_source !== 'municipality') {
                continue;
            }

            $canal->forceFill([
                'municipality_id' => $new,
                'latitude' => $source->latitude,
                'longitude' => $source->longitude,
                'coordinates_source' => $source->coordinates_source,
            ])->save();
            Recorder::info('canals', 'profile_described', "Kanál {$canal->name}: presnejšia mestská časť",
                status: 'ok', subject: $canal, context: ['fields' => ['municipality_id', 'latitude', 'longitude']]);
        }
    }

    private function openCanal(int $id, string $name): ?Canal
    {
        $canal = Canal::query()->find($id);

        return $canal && $canal->name === $name && $canal->claimed_at === null && $canal->merged_into_id === null ? $canal : null;
    }

    public function down(): void
    {
        // Zlúčenia a opravy sa nevracajú — zlúčené kanály ostávajú v koši.
    }
};
