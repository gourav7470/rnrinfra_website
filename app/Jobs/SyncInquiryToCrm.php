<?php

namespace App\Jobs;

use App\Contracts\LeadCrmIntegration;
use App\Models\Inquiry;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncInquiryToCrm implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public int $inquiryId, public string $eventId) {}

    public function handle(): void
    {
        if (! app()->bound(LeadCrmIntegration::class)) {
            return;
        }
        if ($inquiry = Inquiry::find($this->inquiryId)) {
            app(LeadCrmIntegration::class)->synchronize($inquiry, $this->eventId);
        }
    }
}
