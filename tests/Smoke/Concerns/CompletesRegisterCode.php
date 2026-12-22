<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use Livewire\Features\SupportTesting\Testable;

/**
 * Create account sends a WhatsApp code first (owner, 22/12/2026). This taps
 * "Send code on WhatsApp", then types the code the fake engine received and
 * taps "Verify and create account". Stops after the send if a field was refused.
 * Needs FakesWhatsAppEngine on the test.
 */
trait CompletesRegisterCode
{
    private function sendAndVerifyRegisterCode(Testable $screen): Testable
    {
        $screen->call('sendRegisterCode');

        if ($screen->errors()->isNotEmpty()) {
            return $screen;
        }

        return $screen->set('code', $this->lastRegisterCode())->call('register');
    }

    private function lastRegisterCode(): string
    {
        preg_match('/\b(\d{6})\b/', (string) end($this->sentToEngine)['message'], $m);

        return $m[1];
    }
}
