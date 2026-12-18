<?php

namespace App\Http\Controllers\Public;

use App\Contracts\Messageable;
use App\Enums\CanalNotificationTopic;
use App\Enums\ModelStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\MessageStoreRequest;
use App\Models\Message;
use App\Notifications\MessageReceived;
use App\Services\Canals\CanalRecipients;
use App\Services\Canals\CanalRelay;
use App\Services\Canals\CanalTakeover;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Notification;

/**
 * Generické „Poslať správu" pre ľubovoľný Messageable cieľ (podujatie / miesto
 * / kanál…). Povolené typy drží whitelist Message::TARGETS, takže pridanie
 * ďalšieho typu je len o jeho zaradení tam (+ implementácia Messageable).
 *
 * Anti-spam: posielať môžu len prihlásení používatelia s overeným e-mailom.
 * Hostia formulár nevidia — front ich vyzve na registráciu.
 */
class MessageController extends Controller
{
    public function __construct(
        private CanalRecipients $recipients,
        private CanalRelay $relay,
        private CanalTakeover $takeover,
    ) {}

    public function store(MessageStoreRequest $request): JsonResponse
    {
        // Odosielateľ: len prihlásený (401) a overený, neblokovaný účet (403).
        $sender = auth('sanctum')->user();

        if (! $sender) {
            abort(401, __('messages.errors.login_required'));
        }

        if (! $sender->canSendMessages()) {
            abort(403, __('messages.errors.verified_required'));
        }

        $data = $request->validated();

        $target = $this->resolveTarget($data['target_type'], (int) $data['target_id']);

        // Príjemcom je vlastník cieľa. Kanál bez správcu nemá inbox — správa ide
        // e-mailom na jeho kontakt s ponukou prevzatia (CanalRelay). Keď nie je
        // kam doručiť, tlačidlo sa na fronte ani neukáže.
        $recipient = $target->messageRecipient();
        if (! $recipient) {
            if ($this->takeover->addressFor($target) === null) {
                abort(422, __('messages.errors.not_contactable'));
            }

            $this->relay->message($target, $sender, $data['body']);

            return response()->json(['status' => 'ok'], 201);
        }

        if ($recipient->is($sender)) {
            abort(422, __('messages.errors.self'));
        }

        $senderName = $sender->displayName();

        $message = $target->messages()->create([
            'sender_user_id' => $sender->id,
            'recipient_user_id' => $recipient->id,
            'body' => $data['body'],
        ]);

        $notice = new MessageReceived($message, $senderName, (string) $sender->email);
        $canal = $this->recipients->canalOf($target);

        // Správa v inboxe patrí príjemcovi vždy; e-mail len ak si ho nevypol.
        // Ďalší členovia tímu so zapnutými správami dostanú upozornenie.
        if ($this->recipients->mayNotify($canal, $recipient, CanalNotificationTopic::Messages, $notice, $target)) {
            Notification::route('mail', $recipient->email)->notify($notice);
        }

        $this->recipients->fanOut($canal, CanalNotificationTopic::Messages, $notice, [$recipient, $sender], $target);

        return response()->json(['status' => 'ok'], 201);
    }

    /**
     * Nájde cieľ podľa aliasu z whitelistu a overí, že je Messageable.
     */
    private function resolveTarget(string $type, int $id): Messageable&Model
    {
        $class = Message::TARGETS[$type] ?? null;

        if (! $class || ! is_subclass_of($class, Messageable::class)) {
            abort(422, __('messages.errors.unknown_target'));
        }

        return $class::query()
            ->whereIn('status', ModelStatus::publiclyReadableValues())
            ->findOrFail($id);
    }
}
