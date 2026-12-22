<?php

declare(strict_types=1);

namespace Modules\Admin\WhatsApp\Livewire;

use App\WhatsApp\WhatsAppConfig;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Admin > Settings > WhatsApp. Four parts, each its own component so a QR
 * refresh does not redraw the message list: connection, test message,
 * message texts, and the log. Behind EnsureAdmin (route and every Livewire
 * call). The engine's address and key are read from the environment and
 * never shown here.
 */
#[Layout('cuba.layouts.master')]
final class WhatsAppPage extends Component
{
    public function render(WhatsAppConfig $config): View
    {
        return view('admin::whatsapp.page', [
            'configured' => $config->isConfigured(),
            'refusedAddress' => $config->hasRefusedAddress(),
        ])->layoutData([
            'pageTitle' => 'WhatsApp',
            'breadcrumbs' => [
                ['label' => 'System settings', 'route' => 'admin.setting.index'],
                ['label' => 'WhatsApp'],
            ],
        ]);
    }
}
