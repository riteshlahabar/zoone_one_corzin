<?php

declare(strict_types=1);

namespace App\Actions\Setting;

use App\Exceptions\MailBlockedException;
use App\Mail\MailConfigurator;
use App\Mail\TestMail;
use App\Repositories\Contracts\MailSettingRepositoryContract;
use Illuminate\Contracts\Mail\Factory as MailFactory;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends one test message through the saved SMTP account and reports what the
 * provider said.
 *
 * `forgetMailers()` is the load-bearing line. The mail manager caches every
 * mailer it builds, so an operator who saves a corrected password and presses
 * Send test in the same page life would otherwise be tested against the
 * transport built from the old one — and would be told their fix had failed.
 *
 * The dependency is the `Factory` contract rather than the concrete
 * `MailManager`, because `Mail::fake()` swaps a `MailFake` into that binding
 * and a concrete type here would make this Action untestable. `forgetMailers`
 * is not on the contract — both real implementations have it — so the call is
 * guarded rather than assumed.
 */
final class SendTestMailAction
{
    public function __construct(
        private readonly MailSettingRepositoryContract $settings,
        private readonly MailConfigurator $configurator,
        private readonly MailFactory $mailer,
    ) {}

    public function handle(string $recipient): void
    {
        $row = $this->settings->current();

        if ($row === null) {
            throw new MailBlockedException(
                'Save the SMTP details first — there is nothing to test yet.',
            );
        }

        $this->configurator->apply();

        if (method_exists($this->mailer, 'forgetMailers')) {
            $this->mailer->forgetMailers();
        }

        try {
            Mail::to($recipient)->send(new TestMail($row->host));
        } catch (Throwable $e) {
            // The provider's own words are the useful part — "535 authentication
            // failed" tells an operator which field is wrong in a way "could not
            // send" never does. Logged in full, shown trimmed.
            Log::warning('Mail settings test failed.', [
                'admin_id' => auth()->id(),
                'host' => $row->host,
                'error' => $e->getMessage(),
            ]);

            throw new MailBlockedException(
                'The mail server refused the message: '.mb_substr($e->getMessage(), 0, 200),
            );
        }
    }
}
