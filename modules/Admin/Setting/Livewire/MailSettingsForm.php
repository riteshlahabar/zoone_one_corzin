<?php

declare(strict_types=1);

namespace Modules\Admin\Setting\Livewire;

use App\Actions\Setting\Data\MailSettingsData;
use App\Actions\Setting\SaveMailSettingsAction;
use App\Actions\Setting\SendTestMailAction;
use App\Exceptions\MailBlockedException;
use App\Repositories\Contracts\MailSettingRepositoryContract;
use App\Rules\MailHost;
use App\Support\BusinessName;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Admin\Setting\Livewire\Concerns\FocusesFirstInvalidField;

/**
 * The one SMTP account the marketplace sends from — login codes, order mail,
 * everything. Reached from System settings; behind EnsureAdmin like every
 * other panel screen.
 *
 * **The stored password is never rendered back.** `$password` starts empty on
 * every load and an empty value means "keep the saved one", so the secret
 * leaves the database only to build a transport and never travels to a
 * browser, a Livewire payload or the page source. That is also why there is no
 * "show password" toggle to add later.
 *
 * There is no per-seller equivalent of this screen, and that is a decision
 * rather than a gap: a code mailed from a seller's own address would fail
 * SPF/DKIM at the recipient, and a seller cannot be the sender of their own
 * login code. See docs/map/mail-settings.md.
 */
#[Layout('cuba.layouts.master')]
final class MailSettingsForm extends Component
{
    use FocusesFirstInvalidField;

    public string $host = '';

    public string $port = '587';

    public string $encryption = 'tls';

    public string $username = '';

    /** Always blank on load. Empty on submit means "leave the stored one". */
    public string $password = '';

    public string $fromAddress = '';

    public string $fromName = '';

    public string $testRecipient = '';

    /** Is a secret already saved, so the form can say so without showing it. */
    public bool $hasStoredPassword = false;

    public bool $isConfigured = false;

    public function mount(MailSettingRepositoryContract $settings): void
    {
        $row = $settings->current();
        $this->testRecipient = (string) (auth()->user()?->email ?? '');

        if ($row === null) {
            // Nothing saved yet: offer the business name as a starting
            // point rather than an empty field.
            $this->fromName = BusinessName::current();

            return;
        }

        $this->isConfigured = true;
        $this->host = (string) $row->host;
        $this->port = (string) $row->port;
        $this->encryption = (string) ($row->encryption ?? '');
        $this->username = (string) ($row->username ?? '');
        $this->fromAddress = (string) $row->from_address;
        $this->fromName = (string) $row->from_name;
        $this->hasStoredPassword = $row->password !== null && $row->password !== '';
    }

    public function save(SaveMailSettingsAction $save): void
    {
        $this->host = trim($this->host);
        $this->validateAndFocus($this->rules(), $this->messages(), $this->fieldOrder());

        $save->handle(MailSettingsData::fromArray([
            'host' => $this->host,
            'port' => $this->port,
            'encryption' => $this->encryption,
            'username' => $this->username,
            // Blank means unchanged, so null is passed and the Action leaves the
            // stored secret alone.
            'password' => $this->password === '' ? null : $this->password,
            'fromAddress' => $this->fromAddress,
            'fromName' => $this->fromName,
        ]));

        if ($this->password !== '') {
            $this->hasStoredPassword = true;
        }

        $this->isConfigured = true;
        $this->reset('password');

        session()->now('success', 'Mail settings saved. Send a test before relying on them.');
    }

    public function sendTest(SendTestMailAction $send): void
    {
        $this->validateAndFocus(
            ['testRecipient' => ['required', 'email', 'max:150']],
            [
                'testRecipient.required' => 'Enter the address the test should go to.',
                'testRecipient.email' => 'That does not look like a valid email address.',
                'testRecipient.max' => 'An email address cannot exceed 150 characters.',
            ],
            ['testRecipient'],
        );

        try {
            $send->handle($this->testRecipient);
        } catch (MailBlockedException $e) {
            $this->addError('testRecipient', $e->getMessage());
            $this->dispatch('crud-focus-invalid', field: 'testRecipient');

            return;
        }

        session()->now(
            'success',
            'Test message sent to '.$this->testRecipient.'. Check the inbox and the spam folder.',
        );
    }

    public function render(): View
    {
        return view('admin::setting.mail')->layoutData([
            'pageTitle' => 'Mail settings',
            'breadcrumbs' => [
                ['label' => 'System settings', 'route' => 'admin.setting.index'],
                ['label' => 'Mail settings'],
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function rules(): array
    {
        return [
            'host' => ['required', 'string', 'max:150', new MailHost],
            'port' => ['required', 'integer', 'min:1', 'max:65535'],
            // Empty is "no encryption", which a few providers still want on 25.
            'encryption' => ['nullable', 'in:tls,ssl'],
            'username' => ['nullable', 'string', 'max:150'],
            'password' => ['nullable', 'string', 'max:200'],
            'fromAddress' => ['required', 'email', 'max:150'],
            'fromName' => ['required', 'string', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            'host.required' => 'Enter the SMTP host, for example smtp.zoho.in.',
            'host.max' => 'The host cannot exceed 150 characters.',
            'port.required' => 'Enter the SMTP port — usually 587 for TLS or 465 for SSL.',
            'port.integer' => 'The port must be a number.',
            'port.min' => 'The port must be between 1 and 65535.',
            'port.max' => 'The port must be between 1 and 65535.',
            'encryption.in' => 'Choose TLS, SSL, or none.',
            'username.max' => 'The username cannot exceed 150 characters.',
            'password.max' => 'The password cannot exceed 200 characters.',
            'fromAddress.required' => 'Enter the address customers will see mail come from.',
            'fromAddress.email' => 'That does not look like a valid email address.',
            'fromAddress.max' => 'An email address cannot exceed 150 characters.',
            'fromName.required' => 'Enter the sender name, for example ZOONE ONE.',
            'fromName.max' => 'The sender name cannot exceed 100 characters.',
        ];
    }

    /**
     * On-screen order, which is what the first-invalid scroll follows.
     *
     * @return list<string>
     */
    private function fieldOrder(): array
    {
        return ['host', 'port', 'encryption', 'username', 'password', 'fromAddress', 'fromName'];
    }
}
