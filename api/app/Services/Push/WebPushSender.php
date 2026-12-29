<?php

namespace App\Services\Push;

use App\Models\PushSubscription;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/**
 * Odosielateľ Web Push notifikácií.
 *
 * Skutočný šifrovaný VAPID prenos vyžaduje `VAPID_PUBLIC_KEY` a
 * `VAPID_PRIVATE_KEY` v prostredí. Keď kľúče nie sú nastavené, sender
 * bezpečne vráti `false` bez výnimky, aby cron mohol bežať bez chýb.
 */
class WebPushSender
{
    public function isConfigured(): bool
    {
        return filled(config('services.webpush.public_key'))
            && filled(config('services.webpush.private_key'));
    }

    /**
     * @param  array{title: string, body: string, url?: string, tag?: string}  $payload
     */
    public function send(PushSubscription $subscription, array $payload): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        if (class_exists(WebPush::class)) {
            try {
                $webPush = new WebPush([
                    'VAPID' => [
                        'subject' => (string) config('services.webpush.subject', config('app.url')),
                        'publicKey' => (string) config('services.webpush.public_key'),
                        'privateKey' => (string) config('services.webpush.private_key'),
                    ],
                ]);

                $report = $webPush->sendOneNotification(
                    Subscription::create([
                        'endpoint' => $subscription->endpoint,
                        'publicKey' => $subscription->public_key,
                        'authToken' => $subscription->auth_token,
                    ]),
                    json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                );

                return $report->isSuccess();
            } catch (\Throwable $e) {
                Log::warning('WebPush odoslanie zlyhalo.', [
                    'subscription_id' => $subscription->id,
                    'error' => $e->getMessage(),
                ]);

                return false;
            }
        }

        Log::info('WebPush kľúče sú nastavené, ale balík minishlink/web-push nie je nainštalovaný.', [
            'subscription_id' => $subscription->id,
            'title' => $payload['title'],
        ]);

        return false;
    }
}
