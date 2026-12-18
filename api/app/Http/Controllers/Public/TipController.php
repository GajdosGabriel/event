<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\SystemLogs\Recorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Anonymný tip návštevníka na chýbajúce podujatie alebo web farnosti/obce s oznamami.
 * Bez povinného účtu — zaznamená sa do systémového denníka (`tips`) pre operátora.
 */
class TipController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        // Honeypot pasca proti botom.
        if (trim((string) $request->input('website', '')) !== '') {
            return response()->json(['status' => 'ok'], 201);
        }

        $validated = $request->validate([
            'url' => ['nullable', 'string', 'max:500'],
            'note' => ['nullable', 'string', 'max:1000'],
            'email' => ['nullable', 'email', 'max:190'],
        ]);

        $url = trim((string) ($validated['url'] ?? ''));
        $note = trim((string) ($validated['note'] ?? ''));

        if ($url === '' && $note === '') {
            return response()->json([
                'message' => 'Zadajte prosím odkaz na web alebo krátku poznámku.',
            ], 422);
        }

        Recorder::info(
            'tips',
            'tip.submitted',
            'Návštevník poslal tip na podujatie alebo zdroj oznamov.',
            user: auth('sanctum')->user(),
            context: array_filter([
                'url' => $url !== '' ? $url : null,
                'note' => $note !== '' ? $note : null,
                'email' => $validated['email'] ?? null,
            ]),
        );

        return response()->json(['status' => 'ok'], 201);
    }
}
