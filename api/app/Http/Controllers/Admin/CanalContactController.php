<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Canal;
use App\Services\Canals\CanalContacts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Dohľad nad kontaktmi kanálov: prehľad zoznamov, zablokovanie importu
 * a vybavenie žiadosti dotknutej osoby. Mená z cudzích zoznamov sem nechodia —
 * na dohľad stačia počty.
 */
class CanalContactController extends Controller
{
    public function __construct(private CanalContacts $contacts) {}

    public function index(): JsonResponse
    {
        return response()->json(['data' => $this->contacts->overview()]);
    }

    public function block(Request $request, Canal $canal): JsonResponse
    {
        $data = $request->validate(['blocked' => ['required', 'boolean']]);

        $this->contacts->block($canal, (bool) $data['blocked'], $request->user());

        return $this->index();
    }

    public function destroy(Request $request, Canal $canal): JsonResponse
    {
        $this->contacts->purge($canal, $request->user());

        return $this->index();
    }

    /** POST, nie GET: adresa nemá skončiť v logoch servera. */
    public function lookup(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->contacts->lookup($this->email($request))]);
    }

    public function forget(Request $request): JsonResponse
    {
        $this->contacts->forget($this->email($request), $request->user());

        return response()->json(['data' => $this->contacts->lookup($this->email($request))]);
    }

    private function email(Request $request): string
    {
        return $request->validate(['email' => ['required', 'string', 'email', 'max:190']])['email'];
    }
}
