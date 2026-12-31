<?php

namespace App\Jobs;

use App\Models\Canal;
use App\Services\Notices\NoticeEmailIntake;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Odpoveď na vlákno oznamov z e-mailu (`message.received`, ref `notice_email`).
 * Rozbor AI trvá desiatky sekúnd — webhook správu len odovzdá do fronty.
 */
class ProcessNoticeEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    /** AI volanie sa neopakuje naslepo — zlyhanie zostane v denníku. */
    public int $tries = 1;

    public int $timeout = 180;

    /**
     * @param  array<string, mixed>  $conversation
     * @param  array<string, mixed>  $message
     */
    public function __construct(
        public readonly array $conversation,
        public readonly array $message,
        public readonly string $canalId,
    ) {}

    public function handle(NoticeEmailIntake $intake): void
    {
        $canal = Canal::query()->find($this->canalId);

        if ($canal instanceof Canal) {
            $intake->received($canal, $this->conversation, $this->message);
        }
    }
}
