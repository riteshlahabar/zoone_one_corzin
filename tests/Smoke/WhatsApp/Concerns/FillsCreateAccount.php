<?php

declare(strict_types=1);

namespace Tests\Smoke\WhatsApp\Concerns;

use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Account\Livewire\LoginRegister;

/**
 * The Create account tab filled in and "Send code on WhatsApp" tapped, for the
 * register-code tests. Needs FakesWhatsAppEngine on the test.
 */
trait FillsCreateAccount
{
    /** @param  array<string, string>  $override */
    private function sendFor(array $override = []): Testable
    {
        $fields = ['phone' => '9811100088', 'name' => 'Fresh Shopper', 'email' => 'fresh@example.com',
            'password' => 'secret-password', 'passwordConfirmation' => 'secret-password', ...$override];
        $screen = Livewire::test(LoginRegister::class)->call('setMode', 'register');

        foreach ($fields as $field => $value) {
            $screen->set($field, $value);
        }

        return $screen->call('sendRegisterCode');
    }

    private function lastCode(): string
    {
        preg_match('/\b(\d{6})\b/', (string) end($this->sentToEngine)['message'], $m);

        return $m[1];
    }

    private function wrong(string $code): string
    {
        return $code === '000000' ? '111111' : '000000';
    }
}
