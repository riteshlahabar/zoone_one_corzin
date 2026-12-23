<?php

declare(strict_types=1);

namespace Tests\Smoke\WhatsApp\Concerns;

use App\Enums\UserRole;
use App\Models\User;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Seller\Auth\Livewire\MobileCodeSignIn;

/** The steps of the seller login's Mobile side. Use beside FakesWhatsAppEngine. */
trait DrivesSellerMobileSignIn
{
    private const NOT_REGISTERED = 'This number is not registered. Please create an account first.';

    private function send(string $phone): Testable
    {
        return Livewire::test(MobileCodeSignIn::class)->set('phone', $phone)->call('sendCode');
    }

    private function signInByCode(string $phone): Testable
    {
        $screen = $this->send($phone)->assertHasNoErrors()->assertSet('step', 'code');

        return $screen->set('otp', $this->lastCode())->call('verify');
    }

    /** The six digits in the newest WhatsApp the fake engine took. */
    private function lastCode(): string
    {
        preg_match('/\b(\d{6})\b/', (string) end($this->sentToEngine)['message'], $m);

        return $m[1];
    }

    private function other(string $code): string
    {
        return $code === '000000' ? '111111' : '000000';
    }

    private function user(string $phone, UserRole $role, bool $active = true): User
    {
        return User::query()->create([
            'name' => 'User '.$phone, 'email' => "{$role->value}-{$phone}@zooneone.test", 'phone' => $phone,
            'password' => 'password', 'role' => $role, 'is_active' => $active,
        ]);
    }
}
