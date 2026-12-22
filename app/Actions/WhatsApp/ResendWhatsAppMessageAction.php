<?php

declare(strict_types=1);

namespace App\Actions\WhatsApp;

use App\Repositories\Contracts\WhatsAppMessageRepositoryContract;

/**
 * The admin's "Send again" on a failed, unknown or stale message. It goes
 * back in the outbox and the next scheduler run sends it. A message whose
 * fate was unknown may then arrive twice: that is the admin's call to make.
 */
final class ResendWhatsAppMessageAction
{
    public function __construct(private readonly WhatsAppMessageRepositoryContract $outbox) {}

    public function handle(int $id): bool
    {
        return $this->outbox->requeue($id);
    }
}
