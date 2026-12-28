<?php

namespace App\Jobs\Traits;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Queue\Jobs\SyncJob;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Na synchrónnej fronte (`QUEUE_CONNECTION=sync`, lokálny vývoj) beží job
 * priamo v HTTP požiadavke. Zlyhanie externého Accountu (401/500/timeout/503)
 * tak nesmie zhodiť už uloženú webovú akciu na HTTP 500.
 *
 * V asynchrónnej fronte (produkcia) sa výnimka ďalej vyhodí, aby fungoval
 * štandardný retry (`$tries` / `$backoff`).
 */
trait IgnoresSyncAccountErrors
{
    protected function runAgainstAccount(callable $callback): void
    {
        try {
            $callback();
        } catch (ConnectionException|RequestException|HttpExceptionInterface $e) {
            if (! ($this->job instanceof SyncJob)) {
                throw $e;
            }

            Log::warning(class_basename(static::class).': Account request failed on sync queue.', [
                'error' => $e->getMessage(),
            ]);
        }
    }
}
