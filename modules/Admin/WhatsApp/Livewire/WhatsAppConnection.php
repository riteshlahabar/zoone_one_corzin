<?php

declare(strict_types=1);

namespace Modules\Admin\WhatsApp\Livewire;

use App\WhatsApp\Contracts\WhatsAppGateway;
use App\WhatsApp\Data\EngineReply;
use App\WhatsApp\Data\EngineState;
use App\WhatsApp\Data\QrCode;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The engine's state in plain words, the QR code to link a phone, and
 * Refresh / Restart / Log out. The view polls every few seconds only while
 * the number is not linked, and only while this part is on screen.
 *
 * Every property is locked: the browser cannot set the state, the number or
 * the image, and the image is checked again to be a PNG data URL on output.
 */
final class WhatsAppConnection extends Component
{
    #[Locked]
    public string $state = '';

    #[Locked]
    public ?string $number = null;

    #[Locked]
    public ?string $qr = null;

    #[Locked]
    public string $notice = '';

    #[Locked]
    public bool $noticeOk = true;

    public function mount(WhatsAppGateway $gateway): void
    {
        $this->refreshStatus($gateway);
    }

    public function refreshStatus(WhatsAppGateway $gateway): void
    {
        $status = $gateway->status();
        $this->state = $status->state->value;
        $this->number = $status->number;
        $this->qr = null;

        if (! $status->state->mayShowQr()) {
            return;
        }

        $qr = $gateway->qr();

        if ($qr->alreadyConnected) {
            $this->state = EngineState::Connected->value;

            return;
        }

        $this->qr = $qr->imageDataUrl;
    }

    public function restart(WhatsAppGateway $gateway): void
    {
        $this->tell($gateway->restart(), 'restart');
        $this->refreshStatus($gateway);
    }

    public function logout(WhatsAppGateway $gateway): void
    {
        $this->tell($gateway->logout(), 'logout');
        $this->refreshStatus($gateway);
    }

    public function render(): View
    {
        $state = EngineState::tryFrom($this->state) ?? EngineState::NotSetUp;

        return view('admin::whatsapp.connection', [
            'engine' => $state,
            'qrImage' => $this->qr !== null && QrCode::isPngDataUrl($this->qr) ? $this->qr : null,
            'polls' => $state->isReachable() && $state !== EngineState::Connected,
        ]);
    }

    private function tell(EngineReply $reply, string $what): void
    {
        $this->notice = $reply->message;
        $this->noticeOk = $reply->ok;

        Log::info('WhatsApp engine '.$what.' by admin.', ['admin_id' => auth()->id(), 'ok' => $reply->ok]);
    }
}
