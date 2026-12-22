<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Mail\LoginOtpMail;
use App\Mail\SellerPasswordResetMail;
use App\Mail\SubscriptionExpiringMail;
use App\Mail\TestMail;
use App\Models\SellerSubscription;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\MailManager;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Every mail is rendered and handed to the in-memory transport, so a template
 * that cannot render fails here. Mail::fake() alone never renders anything.
 *
 *   php artisan test --filter=MailRenderingSmokeTest
 */
final class MailRenderingSmokeTest extends TestCase
{
    /** @return array<string, array{0: callable(): Mailable, 1: list<string>}> */
    public static function mails(): array
    {
        return [
            'sign-in code' => [fn () => new LoginOtpMail('482913', 10), ['482913', '10 minutes']],
            'test mail' => [fn () => new TestMail('smtp.example.test'), ['Mail is working', 'smtp.example.test']],
            'password reset' => [fn () => new SellerPasswordResetMail('731204', 10), ['731204', '10 minutes']],
            'plan ending' => [fn () => new SubscriptionExpiringMail(
                (new SellerSubscription)->forceFill(['plan_name' => 'Starter', 'ends_at' => '2026-12-20 06:30:00', 'auto_renew' => false]), 'Smoke Kitchen', 3,
            ), ['Starter', 'Smoke Kitchen', '20/12/2026']],
        ];
    }

    /** @param  list<string>  $expected */
    #[DataProvider('mails')]
    public function test_the_mail_renders_and_reaches_the_transport(callable $make, array $expected): void
    {
        config(['mail.default' => 'array']);
        $transport = new ArrayTransport;
        app(MailManager::class)->purge('array');
        app(MailManager::class)->extend('array', fn () => $transport);

        Mail::mailer('array')->to('customer@zooneone.test')->send($make());

        $this->assertCount(1, $transport->messages());
        $message = $transport->messages()->first()->getOriginalMessage();

        foreach ($expected as $text) {
            $this->assertStringContainsString($text, (string) $message->getHtmlBody());
            $this->assertStringContainsString($text, (string) $message->getTextBody());
        }
        $this->assertStringNotContainsString('x-mail::', (string) $message->getHtmlBody());
    }
}
