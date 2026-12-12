<?php

namespace App\Notifications;

use App\Models\NoticeSource;
use App\Notifications\Channels\BellChannel;
use Illuminate\Notifications\Notification;

/**
 * Zvonček pre super-adminov: zo zdroja oznamov pribudol návrh na schválenie.
 */
class NoticeSourceDraftReady extends Notification
{
    public function __construct(
        public readonly NoticeSource $source,
        public readonly int $count,
    ) {}

    public function via(object $notifiable): array
    {
        return [BellChannel::class];
    }

    public function toBell(object $notifiable): array
    {
        $canal = $this->source->loadMissing('canal')->canal;
        $name = $canal?->name ?? 'Zdroj #'.$this->source->id;
        $label = match (true) {
            $this->count === 1 => 'návrh',
            $this->count >= 2 && $this->count <= 4 => 'návrhy',
            default => 'návrhov',
        };

        return [
            'message' => "Zdroj oznamov: {$name} — {$this->count} {$label} na schválenie",
            'link' => '/admin/canals/'.$this->source->canal_id.'/bulletin?source='.$this->source->id,
        ];
    }
}
