<?php

namespace App\Services\OpenAI;

use App\Enums\PersonRole;

/** Kto na podujatí pôsobí — z textu pozvánky a z plagátu. */
class PromptPersons
{
    public function jsonSchema(): array
    {
        return [
            'type' => 'json_schema',
            'json_schema' => [
                'name' => 'event_persons',
                'strict' => true,
                'schema' => [
                    'type' => 'object',
                    'required' => ['persons'],
                    'additionalProperties' => false,
                    'properties' => [
                        'persons' => [
                            'type' => 'array',
                            'items' => [
                                'type' => 'object',
                                'required' => ['name', 'role', 'role_label', 'certain'],
                                'additionalProperties' => false,
                                'properties' => [
                                    'name' => ['type' => 'string'],
                                    'role' => ['type' => 'string', 'enum' => PersonRole::values()],
                                    'role_label' => ['type' => ['string', 'null']],
                                    'certain' => ['type' => 'boolean'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    public function prompt(string $text): array
    {
        return [
            [
                'role' => 'system',
                'content' => 'Z textu pozvánky na podujatie a z priloženého plagátu vypíš ľudí, ktorí na TOMTO podujatí osobne pôsobia.

PATRIA SEM: celebrant, kazateľ, prednášajúci, vedúci (obnovy, chvál, kurzu), účinkujúci hudobník, spevák či herec, moderátor, hosť. Rolu "participant" použi, keď osoba na podujatí zjavne bude, ale úloha nie je uvedená; "organizer" len pre menovaného organizátora.

NEPATRIA SEM: autor fotografie alebo článku, informátor agentúry, kontakt na prihlásenie, svätci, biblické postavy, historické a zosnulé osobnosti, ktorých si podujatie pripomína, ľudia, o ktorých sa len píše (kto koho vymenoval, autor citátu, zakladateľ), kapely, zbory a organizácie.

MENÁ:
- Len celé meno (krstné meno aj priezvisko) v 1. páde, bez titulov a rehoľných skratiek. Skloňovaný tvar preveď na základný („s Petrom Novákom" → "Peter Novák"). Samotné krstné meno alebo samotné priezvisko vynechaj.
- Nikdy nevymýšľaj a nedopĺňaj mená, ktoré v texte ani na plagáte nie sú.
- role_label: krátko po slovensky, čo osoba robí (napr. "hlavný celebrant", "husle"), najviac 60 znakov, bez kontaktov.
- certain: true len ak meno čítaš zreteľne a účasť osoby je z textu jasná.

Ak nikto taký nie je, vráť prázdny zoznam.',
            ],
            ['role' => 'user', 'content' => "Text pozvánky:\n{$text}"],
        ];
    }
}
