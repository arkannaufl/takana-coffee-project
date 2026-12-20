<?php

namespace App\Jobs;

use App\Services\AttachmentService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class PurgeExpiredAttachments implements ShouldQueue
{
    use Queueable;

    public function handle(AttachmentService $service): void
    {
        $service->purgeExpired();
    }
}
