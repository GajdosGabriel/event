<?php

namespace App\Notifications;

use App\Models\NoticeSource;
use App\Notifications\Channels\BellChannel;
use Illuminate\Notifications\Notification;

/**
 * Zvonček pre super-adminov: automatické posúdenie našlo nový zdroj na sledovanie oznamov.
 */
class NoticeSourcePendingApproval extends Notification
{
    public function __construct(
        public readonly NoticeSource $source,
    ) {}

    public function via(object $notifiable): array
    {
        return [BellChannel::class];
    }

    public function toBell(object $notifiable): array
    {
        $canal = $this->source->loadMissing('canal')->canal;
        $name = $canal?->name ?? 'Zdroj #'.$this->source->id;

        return [
            'message' => "Zdroj oznamov na schválenie: {$name}",
            'link' => '/admin/zdroje-oznamov?pending=1',
        ];
    }
}
