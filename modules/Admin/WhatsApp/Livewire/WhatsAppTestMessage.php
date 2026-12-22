<?php

declare(strict_types=1);

namespace Modules\Admin\WhatsApp\Livewire;

use App\Actions\WhatsApp\SendWhatsAppTestAction;
use App\Support\BusinessName;
use App\WhatsApp\Data\SendOutcome;
use App\WhatsApp\WhatsAppNumber;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;
use Modules\Admin\WhatsApp\Livewire\Concerns\FocusesFirstInvalidField;

/**
 * One test message, sent at once. Five per admin per ten minutes: every
 * message leaves from the business number, and bursts get numbers blocked.
 */
final class WhatsAppTestMessage extends Component
{
    use FocusesFirstInvalidField;

    private const LIMIT = 5;

    public string $phone = '';

    public string $text = '';

    public string $result = '';

    public bool $resultOk = false;

    public function mount(): void
    {
        $this->text = 'Test message from '.BusinessName::current().'. WhatsApp messages are working.';
    }

    public function send(SendWhatsAppTestAction $send): void
    {
        $this->reset('result');
        $this->validateAndFocus(
            [
                'phone' => ['required', 'string', 'max:16', function (string $attribute, mixed $value, \Closure $fail): void {
                    if (WhatsAppNumber::tenDigits((string) $value) === null) {
                        $fail('Enter a 10-digit mobile number starting with 6, 7, 8 or 9.');
                    }
                }],
                'text' => ['required', 'string', 'max:500'],
            ],
            [
                'phone.required' => 'Enter the mobile number the test should go to.',
                'phone.max' => 'Enter a 10-digit mobile number starting with 6, 7, 8 or 9.',
                'text.required' => 'Enter the text of the test message.',
                'text.max' => 'Keep the test message under 500 characters.',
            ],
            ['phone', 'text'],
        );

        $key = 'whatsapp-test:'.auth()->id();

        if (RateLimiter::tooManyAttempts($key, self::LIMIT)) {
            $this->addError('phone', 'Too many test messages. Try again in '.(int) ceil(RateLimiter::availableIn($key) / 60).' minutes.');
            $this->focusFirstInvalid(['phone']);

            return;
        }

        RateLimiter::hit($key, 600);

        $outcome = $send->handle($this->phone, $this->text, (int) auth()->id());
        $this->resultOk = $outcome === SendOutcome::Sent;
        $this->result = $this->resultOk
            ? 'Sent to '.WhatsAppNumber::masked($this->phone).'. Check the phone.'
            : 'Not sent: '.$outcome->label().'.';
    }

    public function render(): View
    {
        return view('admin::whatsapp.test');
    }
}
