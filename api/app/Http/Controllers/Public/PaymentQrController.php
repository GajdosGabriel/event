<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\Tickets\QrCodeGenerator;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Bankový SEPA QR kód (štandard EPC069-12, podporovaný slovenskými bankami
 * Tatra banka, SLSP George, VÚB, ČSOB, Fio, mBank, Revolut, 365.bank).
 */
class PaymentQrController extends Controller
{
    public function svg(Request $request, QrCodeGenerator $qrCodes): Response
    {
        $iban = strtoupper(preg_replace('/\s+/', '', (string) $request->query('iban', '')) ?? '');
        $recipient = trim((string) $request->query('recipient', ''));
        $amountCents = (int) $request->query('amount', 0);
        $currency = strtoupper(trim((string) $request->query('currency', 'EUR')));
        $vs = preg_replace('/[^0-9A-Za-z]/', '', (string) $request->query('vs', '')) ?? '';
        $note = trim((string) $request->query('note', ''));
        $swift = strtoupper(preg_replace('/\s+/', '', (string) $request->query('swift', '')) ?? '');

        if ($iban === '' || ! preg_match('/^[A-Z]{2}[0-9]{2}[A-Z0-9]{11,30}$/', $iban)) {
            abort(422, 'Neplatný IBAN.');
        }

        $amountLine = $amountCents > 0
            ? $currency.number_format($amountCents / 100, 2, '.', '')
            : '';

        $remittance = trim(implode(' ', array_filter([
            $vs !== '' ? 'VS'.$vs : null,
            $note !== '' ? $note : null,
        ])));

        $payload = implode("\n", [
            'BCD',
            '002',
            '1',
            'SCT',
            substr($swift, 0, 11),
            mb_substr($recipient !== '' ? $recipient : 'Tixio', 0, 70),
            $iban,
            $amountLine,
            '',
            '',
            mb_substr($remittance, 0, 140),
        ]);

        return response($qrCodes->svgForUrl($payload, margin: 16), 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
