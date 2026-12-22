<?php

namespace App\Services\OpenAI;

/**
 * AI prompt na sformulovanie krátkeho, zrozumiteľného popisu dopravy a parkovania
 * pre nové miesto (`venue`) po zistení jeho adresy a overených dát z OpenStreetMap.
 *
 * DÔLEŽITÉ: Model nesmie vymýšľať čísla liniek MHD, ceny parkovania ani trasy zo
 * staníc, ktoré nie sú v dodaných vstupných dátach. Slúži iba na prehľadné
 * sformulovanie overených faktov do 1–3 viet pre návštevníka, ktorý mesto nepozná.
 */
class PromptTransit
{
    public function jsonSchema(): array
    {
        return [
            'type' => 'json_schema',
            'json_schema' => [
                'name' => 'venue_transit_note_schema',
                'strict' => true,
                'schema' => [
                    'type' => 'object',
                    'required' => [
                        'note',
                        'parking_note',
                    ],
                    'properties' => [
                        'note' => ['type' => ['string', 'null']],
                        'parking_note' => ['type' => ['string', 'null']],
                    ],
                    'additionalProperties' => false,
                ],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $venueData  Názov, adresa, obec a voliteľne surové `transit_info` z OpenStreetMap.
     */
    public function prompt(array $venueData): array
    {
        $jsonInput = json_encode($venueData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return [
            [
                'role' => 'system',
                'content' => 'Si vecný a konzervatívny redaktor dopravných informácií pre návštevníkov podujatí na Slovensku.

Tvojou úlohou je z overených údajov o mieste (názov, adresa, zastávky MHD z OpenStreetMap, stanice, parkoviská) napísať krátky, zrozumiteľný popis pre človeka, ktorý mesto nepozná.

PRAVIDLÁ:
- Nikdy nevymýšľaj čísla liniek MHD, smery, časy jázd, ceny lístkov ani ceny parkovania.
- Vychádzaj výhradne z údajov v JSON vstupe.
- Ak vstupe chýbajú zastávky MHD (pole stops je prázdne alebo chýba), nastav note na null.
- Ak vstupe chýbajú parkoviská (pole parking je prázdne alebo chýba), nastav parking_note na null.
- V texte note uveď:
  1. Na ktorej najbližšej zastávke vystúpiť a približný čas pešo.
  2. Aké linky tam stoja (odlíš denné linky a nočné spoje začínajúce na N, napr. N34).
  3. Ak je uvedená železničná alebo autobusová stanica, stručne uveď vzdialenosť a že presný spoj si overí cez plánovač.
- Drž sa rozsahu 1 až 3 krátke vety v slovenčine bez marketingového jazyka.
- V texte parking_note stručne uveď najbližšie verejné parkovisko, čas pešo a či je podľa vstupu bezplatné alebo platené (ak je fee = null, cenu neuvádzaj).
- Vráť iba validný JSON podľa schémy.',
            ],
            [
                'role' => 'user',
                'content' => "Vstupné dáta miesta:\n{$jsonInput}\n\n"
                    ."Vráť JSON objekt s kľúčmi:\n"
                    ."- note (krátky popis MHD pre návštevníka alebo null)\n"
                    ."- parking_note (krátky popis parkovania alebo null)\n\n"
                    .'Vráť iba validný JSON bez ďalšieho textu.',
            ],
        ];
    }

    public function validator(): array
    {
        return [
            'note' => 'sometimes|nullable|string|max:1000',
            'parking_note' => 'sometimes|nullable|string|max:500',
        ];
    }
}
