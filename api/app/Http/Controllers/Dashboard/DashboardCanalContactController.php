<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Canal;
use App\Services\Canals\CanalContacts;
use App\Services\Canals\ContactTextParser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Import kontaktov kanála (CanalContacts). Rovnako ako tím bez `permission:`
 * middlewaru — právo je per kanál (CanalPolicy::manageTeam).
 */
class DashboardCanalContactController extends Controller
{
    public function __construct(private CanalContacts $contacts) {}

    public function index(Canal $canal): JsonResponse
    {
        $this->authorize('manageTeam', $canal);

        return $this->payload($canal);
    }

    /** Počty sledovateľov kanála (spolu / s e-mailom / z importu). */
    public function followers(Canal $canal): JsonResponse
    {
        $this->authorize('manageTeam', $canal);

        return response()->json(['data' => $this->contacts->followerStats($canal)]);
    }

    /** Správa sledovateľom, ktorí dostávajú e-maily. */
    public function message(Request $request, Canal $canal): JsonResponse
    {
        $this->authorize('manageTeam', $canal);

        $data = $request->validate([
            'subject' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $sent = $this->contacts->messageFollowers(
            $canal, strip_tags(trim($data['subject'])), strip_tags(trim($data['body'])), $request->user(),
        );

        return response()->json(['data' => ['sent' => $sent]]);
    }

    public function store(Request $request, Canal $canal): JsonResponse
    {
        $this->authorize('manageTeam', $canal);

        $data = $request->validate([
            'contacts' => ['required', 'array', 'min:1', 'max:'.CanalContacts::LIMIT],
            'contacts.*.email' => ['required', 'string', 'email', 'max:190'],
            'contacts.*.name' => ['nullable', 'string', 'max:190'],
            'consent' => ['accepted'],
        ]);

        $this->contacts->import($canal, array_values($data['contacts']), $request->user());

        return $this->payload($canal);
    }

    /** Návrh mien k adresám pomocou AI — nič neukladá. */
    public function parse(Request $request, ContactTextParser $parser, Canal $canal): JsonResponse
    {
        $this->authorize('manageTeam', $canal);
        abort_if($this->contacts->isBlocked($canal), 403, __('canal_team.contacts_blocked'));

        $data = $request->validate(['text' => ['required', 'string', 'max:30000']]);

        set_time_limit(150);

        try {
            return response()->json(['data' => $parser->parse($canal, $data['text'])]);
        } catch (HttpExceptionInterface $e) {
            throw $e;
        } catch (\RuntimeException $e) {
            Log::warning('Rozpoznanie kontaktov zlyhalo.', ['canal_id' => $canal->id, 'error' => $e->getMessage()]);

            abort(503, __('canal_team.contacts_ai_failed'));
        }
    }

    public function destroy(Canal $canal, ?int $contact = null): JsonResponse
    {
        $this->authorize('manageTeam', $canal);

        $this->contacts->remove($canal, $contact);

        return $this->payload($canal);
    }

    private function payload(Canal $canal): JsonResponse
    {
        return response()->json(['data' => $this->contacts->list($canal)]);
    }
}
