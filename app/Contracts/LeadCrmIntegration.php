<?php

namespace App\Contracts;

use App\Models\Inquiry;

interface LeadCrmIntegration
{
    /** Implement in an authorized CRM adapter. Use the event ID as the remote idempotency key. */
    public function synchronize(Inquiry $inquiry, string $eventId): void;
}
