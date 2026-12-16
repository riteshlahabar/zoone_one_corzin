<?php

declare(strict_types=1);

namespace Modules\Customer\Account\Livewire;

use App\Actions\Account\ChangeAccountPasswordAction;
use App\Actions\Account\SignOutOtherSessionsAction;
use App\Livewire\Concerns\ExplainsClearedPasswords;
use App\Livewire\Concerns\ThrottlesPasswordChecks;
use App\Models\User;
use App\Repositories\Contracts\AccountSessionRepositoryContract;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Modules\Customer\Account\Livewire\Concerns\FocusesFirstInvalidField;
use Throwable;

/**
 * Account → Security (`zoone_one_customer_security.html`): change password,
 * see signed-in devices, sign the others out.
 *
 * Both actions are gated by `current_password`, and every plaintext box is
 * cleared on success and on failure — Livewire returns public properties with
 * the response, so a password left in one would ride back with the errors.
 *
 * Not built from the design: two-step verification, mobile and email
 * verification, and sign-in / account-change alerts. None has an SMS gateway,
 * a mailer flow or a column behind it yet (see open-questions.md, SMS/OTP).
 */
#[Layout('customer::layouts.app')]
#[Title('Security — ZOONE ONE')]
final class AccountSecurity extends Component
{
    use ExplainsClearedPasswords;
    use FocusesFirstInvalidField;
    use ThrottlesPasswordChecks;

    public string $currentPassword = '';

    public string $password = '';

    public string $passwordConfirmation = '';

    public string $signOutPassword = '';

    public function render(): View
    {
        $sessions = app(AccountSessionRepositoryContract::class);

        return view('customer::account.security', [
            'customer' => $this->customer(),
            'tracked' => $sessions->isTracked(),
            'devices' => $sessions->forUser((int) $this->customer()->id)
                ->map(fn (object $row): array => $this->describe($row)),
        ]);
    }

    public function changePassword(): void
    {
        try {
            $this->checkingCurrentPassword('currentPassword', fn () => $this->validateAndFocus([
                'currentPassword' => ['required', 'current_password'],
                'password' => ['required', 'string', 'min:8', 'same:passwordConfirmation', 'different:currentPassword'],
                'passwordConfirmation' => ['required'],
            ], [
                'currentPassword.required' => 'Enter your current password.',
                'currentPassword.current_password' => 'That is not your current password.',
                'password.required' => 'Enter a new password.',
                'password.min' => 'A new password needs at least 8 characters.',
                'password.same' => 'The two new passwords do not match.',
                'password.different' => 'Choose a password different from your current one.',
                'passwordConfirmation.required' => 'Repeat the new password to confirm it.',
            ], ['currentPassword', 'password', 'passwordConfirmation']));
        } catch (Throwable $e) {
            $this->explainClearedPasswords($e, 'password', $this->password);
            $this->clearPasswords();

            throw $e;
        }

        app(ChangeAccountPasswordAction::class)->handle($this->customer(), $this->password);
        $this->clearPasswords();

        $this->js("notify('Your password was changed.')");
    }

    public function signOutOthers(): void
    {
        try {
            $this->checkingCurrentPassword('signOutPassword', fn () => $this->validateAndFocus(
                ['signOutPassword' => ['required', 'current_password']],
                [
                    'signOutPassword.required' => 'Enter your password to sign out other devices.',
                    'signOutPassword.current_password' => 'That is not your current password.',
                ],
                ['signOutPassword'],
            ));
        } catch (Throwable $e) {
            $this->signOutPassword = '';

            throw $e;
        }

        $ended = app(SignOutOtherSessionsAction::class)->handle($this->customer(), session()->getId());
        $this->signOutPassword = '';

        $this->js($ended > 0
            ? "notify('Signed out of ".$ended.' other '.($ended === 1 ? 'device' : 'devices').".')"
            : "notify('No other devices were signed in.')");
    }

    /** @return array{current: bool, device: string, ip: string, seen: string} */
    private function describe(object $row): array
    {
        return [
            'current' => $row->id === session()->getId(),
            'device' => $this->deviceName((string) ($row->user_agent ?? '')),
            'ip' => (string) ($row->ip_address ?? 'Unknown'),
            'seen' => IstDate::dateTime(CarbonImmutable::createFromTimestampUTC((int) $row->last_activity)),
        ];
    }

    /** "Windows · Chrome" from a user agent. A label, never trusted for anything. */
    private function deviceName(string $agent): string
    {
        $os = match (true) {
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'iPhone'), str_contains($agent, 'iPad') => 'iOS',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Mac OS') => 'Mac',
            str_contains($agent, 'Linux') => 'Linux',
            default => 'Unknown device',
        };

        $browser = match (true) {
            str_contains($agent, 'Edg/') => 'Edge',
            str_contains($agent, 'Chrome/') => 'Chrome',
            str_contains($agent, 'Firefox/') => 'Firefox',
            str_contains($agent, 'Safari/') => 'Safari',
            default => 'Browser',
        };

        return $os.' · '.$browser;
    }

    private function clearPasswords(): void
    {
        $this->currentPassword = '';
        $this->password = '';
        $this->passwordConfirmation = '';
    }

    private function customer(): User
    {
        $customer = Auth::user();

        abort_if($customer === null, 403);

        return $customer;
    }
}
