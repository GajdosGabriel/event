<?php

use App\Models\Canal;
use App\Services\Resources\ResourceMerger;
use App\Services\SystemLog\Recorder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Ten istý organizátor pod rôznym zápisom (kontrola 5. 12. 2026): „Biskup
 * Haľko" a „Biskup Jozef Haľko", tri zápisy Rady pre mládež KBS, katRande,
 * RTVS… Dvojice sú overené podľa názvu, obce a obsahu podujatí.
 *
 * Nezlučuje sa: nadriadená s podriadenou, spoločný organizátor, miestne
 * skupiny toho istého hnutia v rôznych mestách a neoverené dvojice.
 *
 * Názov zlúčeného kanála ostáva aliasom pre ďalšie importy. Robí sa len
 * vtedy, keď záznamy ešte sedia ID aj názvom; prevzatý kanál sa nemení.
 */
return new class extends Migration
{
    /** Zdroj => [cieľ, názov zdroja, názov cieľa]. */
    private const CANAL_MERGES = [
        765 => [239, 'Biskup Haľko', 'Biskup Jozef Haľko'],
        442 => [9, 'Rada pre mládež KBS', 'Rada pre mládež a univerzity KBS'],
        1131 => [9, 'Rada pre mládež pri Konferencii biskupov Slovenska', 'Rada pre mládež a univerzity KBS'],
        1693 => [9, 'Rada mladez a univerzity', 'Rada pre mládež a univerzity KBS'],
        340 => [999, 'Rada zdravotníctva pri KBS', 'Rada pre pastoráciu v zdravotníctve KBS'],
        715 => [999, 'Rada pre zdravotníctvo Konferencie biskupov Slovenska', 'Rada pre pastoráciu v zdravotníctve KBS'],
        413 => [74, 'Sociálna subkomisia KBS', 'Sociálna subkomisia Teologickej komisie KBS'],
        631 => [243, 'Pápežská nadácia Pomoc Cirkvi v núdzi (ACN)', 'Pápežská nadácia ACN – Pomoc trpiacej Cirkvi'],
        881 => [616, 'teologicko-spirituálna komisia pri KVRPS', 'Teologicko-spirituálna komisia Konferencie vyšších rehoľných predstavených na Slovensku (KVRPS)'],
        892 => [496, 'p. Artur Cierlicki', 'Artur Cierlicki, SAC'],
        613 => [271, 'tešitelia z Getseman', 'Rehoľa bratov Tešiteľov z Getsemán'],
        1643 => [93, 'Ekumenické spoločenstvo cirkví na území mesta Košice', 'Ekumenické spoločenstvo cirkví a náboženských spoločností na území mesta Košice'],
        1175 => [36, 'Biskupský úrad Spišskej diecézy', 'Spišská diecéza'],
        476 => [1404, 'redakcia vedeckého časopisu Studia Biblica Slovaca', 'redakcia časopisu Studia Biblica Slovaca'],
        672 => [477, 'Dobrá kniha', 'Vydavateľstvo Dobrá kniha'],
        1430 => [537, 'Komunita sv. Egídia', 'Komunita Sant’Egidio'],
        579 => [1070, 'Diecézne centrum mládeže (DCM) Maják', 'Diecézne centrum Maják'],
        733 => [1070, 'Diecézne centrum pre mládež Maják', 'Diecézne centrum Maják'],
        653 => [1134, 'Úrad pre apoštolát ochrany života v Košiciach', 'Úrad pre apoštolát ochrany života v Košickej arcidiecéze'],
        1148 => [1134, 'Košický Úrad pre apoštolát ochrany života', 'Úrad pre apoštolát ochrany života v Košickej arcidiecéze'],
        1359 => [686, 'katRande.org', 'katRande o.z'],
        756 => [745, 'Castellum n.o. v spolupráci s Nitrianskym biskupstvom', 'Castellum, n. o.'],
        721 => [778, 'Komisia Konferencie biskupov Slovenska pre prípravu a realizáciu Jubilejného roka 2025', 'Komisia pre prípravu a slávenie Jubilejného roka 2025 na Slovensku'],
        1761 => [848, 'Združenie exallievov dona Bosca', 'Združenie exallievov a priateľov dona Bosca na Slovensku'],
        1192 => [903, 'Spoločenstvo Človek a Viera', 'Spoločenstvo kresťanských fotografov Človek a Viera'],
        1456 => [953, 'Laický inštitút Synov a dcér Nepoškvrneného Srdca Panny Márie v Zjavení Pána - Miles Jesu', 'Miles Jesu'],
        960 => [1252, 'Škola umenia a remesiel sv. Petra', 'Škola umenia a remesiel svätého Petra vo Vatikáne'],
        1290 => [991, 'Rektor Baziliky sv. Benedikta', 'Rektorát Baziliky sv. Benedikta opáta'],
        1325 => [1145, 'farnosť Miloslavov', 'Fara Miloslavov'],
        1146 => [1196, 'Teologický inštitút Teologickej fakulty Katolíckej univerzity (KU) v Spišskej Kapitule-Spišskom Podhradí', 'Teologický inštitút Spišská Kapitula'],
        1202 => [1718, 'saleziánok GPS', 'Saleziánky z projektu GPS'],
        1528 => [1263, 'Worldpriest Írsko', 'WorldPriest'],
        1806 => [1315, 'Františkánska komunita', 'komunita františkánov'],
        2005 => [1927, 'Bratislavská komunita bratov františkánov', 'Bratislavskí františkáni'],
        2004 => [1927, 'Menší bratia – františkáni v Bratislave', 'Bratislavskí františkáni'],
        1634 => [1386, 'Centrum pre duchovné povolanie', 'Centrum pre duchovné povolania RKFÚ sv. Mikuláša'],
        1394 => [519, 'združenie Laura', 'Združenie mladých Laura'],
        1617 => [1504, 'RTVS – Slovenská televízia', 'RTVS'],
        1773 => [1622, 'Vodkyne a skauti Európy', 'Združenie katolíckych vodkýň a skautov Európy na Slovensku'],
        792 => [354, 'bratislavskí kapucíni', 'Bratia kapucíni'],
        435 => [1208, 'Spoločenstvo slobodných túžiacich po dobrom a vymodlenom manželstve – Nádej', 'Nádej - spoločenstvo slobodných'],
        1783 => [1063, 'Veľvyslanectvo Poľskej republiky na Slovensku', 'Veľvyslanectvo Poľskej republiky v Bratislave'],
        1586 => [1564, 'Medzinárodná aliancia pre pokoj a bezpečnosť', 'Medzinárodná aliancia pre mier a bezpečnosť'],
        178 => [1041, 'Enoia', 'psychologicko-fyziatrické centrum Enoia'],
        1366 => [1041, 'Centrum celého človeka - ENOIA', 'psychologicko-fyziatrické centrum Enoia'],
        365 => [1096, 'RADOSTNÁ', 'Projekt Radostná'],
        64 => [695, 'Považská Bystrica – Rozkvet', 'Farnosť Považská Bystrica-Rozkvet (Saletíni)'],
        1618 => [695, 'Saletini Rozkvet', 'Farnosť Považská Bystrica-Rozkvet (Saletíni)'],
    ];

    public function up(): void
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

    /** Väzba zdroja na miesto, ktoré má cieľ rovnako silnú alebo silnejšiu, nič nepridáva. */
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

    private function openCanal(int $id, string $name): ?Canal
    {
        $canal = Canal::query()->find($id);

        return $canal && $canal->name === $name && $canal->claimed_at === null && $canal->merged_into_id === null ? $canal : null;
    }

    public function down(): void
    {
        // Zlúčenia sa nevracajú — zlúčené kanály ostávajú v koši.
    }
};
