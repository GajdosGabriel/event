<?php

namespace App\Services\Canals;

use App\Models\Canal;
use App\Services\OpenAI\AiUsageRecorder;
use App\Services\OpenAI\ChatGPT;
use Illuminate\Support\Str;

/**
 * Neupravený zoznam kontaktov → dvojice meno a e-mail, s pomocou AI.
 *
 * Adresy aj telefónne čísla sa z textu odstránia ešte pred odoslaním: model
 * dostane značky a mená. Adresy preto nemôže ani pomýliť, ani vymyslieť.
 */
class ContactTextParser
{
    /** Strop adries na jedno spracovanie — odpoveď modelu musí ostať celá. */
    public const MAX_EMAILS = 300;

    private const EMAIL = '/[^\s<>,;:"\'()\[\]|]+@[^\s<>,;:"\'()\[\]|]+\.[^\s<>,;:"\'()\[\]|.]+/u';

    public function __construct(
        private readonly ChatGPT $chatGPT,
        private readonly AiUsageRecorder $usage,
    ) {}

    /** @return list<array{email: string, name: ?string}> */
    public function parse(Canal $canal, string $text): array
    {
        $emails = [];

        $masked = preg_replace_callback(self::EMAIL, function (array $match) use (&$emails) {
            $email = mb_strtolower($match[0]);

            if (filter_var($email, FILTER_VALIDATE_EMAIL, FILTER_FLAG_EMAIL_UNICODE) === false) {
                return ' ';
            }

            $index = array_search($email, $emails, true);

            if ($index === false) {
                $emails[] = $email;
                $index = count($emails) - 1;
            }

            return '<E'.($index + 1).'>';
        }, $text);

        abort_if($emails === [], 422, __('canal_team.contacts_none'));
        abort_if(count($emails) > self::MAX_EMAILS, 422, __('canal_team.contacts_ai_limit', ['limit' => self::MAX_EMAILS]));

        // Telefóny, rodné čísla a čísla účtov model nepotrebuje.
        $masked = preg_replace(['/\b[A-Z]{2}\d{2}(?: ?[A-Z0-9]{4}){3,}\b/', '/\+?\d[\d \/.-]{5,}\d/'], ' ', (string) $masked);

        $names = collect($this->usage->within($canal, fn () => $this->chatGPT->extractContactNames($masked)))
            ->mapWithKeys(fn (array $row) => [(int) $row['id'] => trim(Str::limit(strip_tags((string) $row['name']), 180, ''))]);

        return array_map(fn (string $email, int $index) => [
            'email' => $email,
            'name' => $names->get($index + 1) ?: null,
        ], $emails, array_keys($emails));
    }
}
