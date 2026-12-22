<?php

declare(strict_types=1);

namespace Modules\Admin\WhatsApp\Livewire;

use App\Actions\WhatsApp\ResendWhatsAppMessageAction;
use App\Models\WhatsAppMessage;
use App\Repositories\Contracts\WhatsAppMessageRepositoryContract;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The last messages: when, to whom (number partly hidden), which message,
 * status and error, with Send again on failed, unknown and stale rows.
 * Login codes never appear: they are not written to the outbox.
 */
final class WhatsAppLog extends Component
{
    use WithPagination;

    private const STATUSES = [
        WhatsAppMessage::PENDING, WhatsAppMessage::SENDING, WhatsAppMessage::SENT, WhatsAppMessage::FAILED,
        WhatsAppMessage::UNKNOWN, WhatsAppMessage::STALE, WhatsAppMessage::SKIPPED,
    ];

    #[Url(as: 'wa_status')]
    public string $status = '';

    public string $notice = '';

    public function updatedStatus(): void
    {
        if (! in_array($this->status, self::STATUSES, true)) {
            $this->status = '';
        }

        $this->resetPage('logPage');
    }

    public function resend(int $id, ResendWhatsAppMessageAction $resend): void
    {
        $this->notice = $resend->handle($id)
            ? 'Put back in the queue. It goes out within a minute or two.'
            : 'That message cannot be sent again.';
    }

    public function render(WhatsAppMessageRepositoryContract $outbox): View
    {
        $status = in_array($this->status, self::STATUSES, true) ? $this->status : '';

        return view('admin::whatsapp.log', [
            'rows' => $outbox->paginateLog(15, $status),
            'statuses' => self::STATUSES,
        ]);
    }
}
