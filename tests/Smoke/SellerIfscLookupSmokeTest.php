<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Models\SellerBankAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Seller\Account\Livewire\BankDetailsForm;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\TestCase;

/**
 * The IFSC box fills bank name and branch. Every reply is faked.
 *
 *   php artisan test --filter=SellerIfscLookupSmokeTest
 */
final class SellerIfscLookupSmokeTest extends TestCase
{
    use BuildsASellerStore, RefreshDatabase;

    private const NUMBER = '50100012345678';

    private const NOT_FOUND = 'IFSC not found. Please check the code.';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        $this->buildApprovedStore('smoke-ifsc');
    }

    public function test_a_known_code_fills_bank_and_branch_and_is_asked_for_once(): void
    {
        $this->fakeBranch('SBIN0000001', ['BRANCH' => ' <b>KOLKATA</b>  MAIN ', 'BANK' => str_repeat('B', 200)]);

        $this->leaveIfsc($this->form(), 'sbin 0000001')
            ->assertSet('form.bank_name', str_repeat('B', 120))
            ->assertSet('form.branch', '<b>KOLKATA</b> MAIN')
            ->assertSee('Branch found in KOLKATA.')
            ->assertDontSeeHtml('<b>KOLKATA</b>')
            // Filled values stay the seller's to change.
            ->set('form.bank_name', 'State Bank')
            ->call('lookUpIfsc')
            ->assertSet('form.bank_name', 'State Bank')
            ->call('submit')->assertHasNoErrors();

        $this->assertSame('State Bank', SellerBankAccount::query()->sole()->bank_name);

        // A second screen is answered from the cache.
        $this->leaveIfsc($this->leaveIfsc($this->form(), 'X'), 'SBIN0000001')->assertSet('form.branch', '<b>KOLKATA</b> MAIN');
        Http::assertSentCount(1);
    }

    public function test_only_the_ifsc_is_sent(): void
    {
        $this->fakeBranch('SBIN0000001');
        $this->leaveIfsc($this->form(), 'SBIN0000001');

        Http::assertSent(function (Request $request): bool {
            $sent = strtolower($request->body().json_encode($request->headers()));

            foreach ([self::NUMBER, 'smoke', $this->owner->email, (string) config('app.name'), (string) config('app.url')] as $private) {
                $this->assertStringNotContainsString(strtolower($private), $sent);
            }

            return $request->method() === 'GET'
                && $request->url() === 'https://ifsc.razorpay.com/SBIN0000001'
                && $request->body() === ''
                && $request->header('User-Agent') === ['Mozilla/5.0'];
        });
    }

    public function test_an_unknown_code_is_refused_on_the_field_and_on_save(): void
    {
        Http::fake(['ifsc.razorpay.com/*' => Http::response('"Not Found"', 404)]);

        $this->leaveIfsc($this->form(['bank_name' => 'Any Bank']), 'SBIN0999999')
            ->assertHasErrors('form.ifsc')
            ->assertSee(self::NOT_FOUND)
            ->call('recheck')->assertSee(self::NOT_FOUND)
            ->call('submit')->assertHasErrors('form.ifsc')->assertSee(self::NOT_FOUND);

        // Saved without leaving the box first: still checked.
        $this->form(['bank_name' => 'Any Bank', 'ifsc' => 'SBIN0999999'])->call('submit')->assertHasErrors('form.ifsc');

        $this->assertSame(0, SellerBankAccount::query()->count());
    }

    public function test_a_directory_that_cannot_answer_never_blocks_a_save(): void
    {
        $replies = [
            Http::failedConnection(),
            Http::response('', 500),
            Http::response('<h1>Gone</h1>', 404),
            Http::response('', 302, ['Location' => 'https://example.com/']),
            Http::response('not json'),
            Http::response(['BANK' => ['x'], 'IFSC' => 'HDFC0001234']),
        ];
        $sequence = Http::sequence();
        array_walk($replies, fn ($reply) => $sequence->pushResponse($reply));
        Http::fake(['ifsc.razorpay.com/*' => $sequence]);

        foreach ($replies as $ignored) {
            SellerBankAccount::query()->delete();

            $this->leaveIfsc($this->form(), 'HDFC0001234')
                ->assertHasNoErrors()
                ->assertSee('We could not check this IFSC just now.')
                ->set('form.bank_name', 'HDFC Bank')
                ->set('form.branch', 'Baner')
                ->call('submit')->assertHasNoErrors();

            $this->assertSame('Baner', SellerBankAccount::query()->sole()->branch);
        }

        // Failures are not cached, and a save does not ask a second time.
        Http::assertSentCount(count($replies));
    }

    public function test_a_new_code_refills_and_a_loaded_account_is_left_alone(): void
    {
        $this->fakeBranch('SBIN0000001');
        $this->fakeBranch('HDFC0001234', ['BANK' => 'HDFC Bank', 'BRANCH' => 'BANER', 'CITY' => 'PUNE']);

        $this->leaveIfsc($this->leaveIfsc($this->form(), 'SBIN0000001'), 'HDFC0001234')
            ->assertSet('form.bank_name', 'HDFC Bank')
            ->assertSet('form.branch', 'BANER')
            ->assertSee('Branch found in PUNE.')
            ->set('form.branch', 'My own words')
            ->call('submit')->assertHasNoErrors();
        Http::assertSentCount(2);

        Livewire::actingAs($this->owner)->test(BankDetailsForm::class)
            ->call('lookUpIfsc')
            ->assertSet('form.branch', 'My own words')
            ->call('submit')->assertHasNoErrors();
        Http::assertSentCount(2);
    }

    public function test_a_badly_formed_code_is_never_sent_and_lookups_are_limited(): void
    {
        config(['banking.ifsc.lookups_per_minute' => 1]);
        $this->fakeBranch('SBIN0000001');

        $form = $this->leaveIfsc($this->form(), 'SBIN/../../x');
        Http::assertNothingSent();

        $this->leaveIfsc($form, 'SBIN0000001')->assertSet('form.bank_name', 'State Bank of India');
        $this->leaveIfsc($form, 'SBIN0000002')
            ->assertSee('We could not check this IFSC just now.')
            // The first code's bank is not left standing beside the second code.
            ->assertSet('form.bank_name', '');
        Http::assertSentCount(1);
    }

    /** @param  array<string, mixed>  $over */
    private function fakeBranch(string $ifsc, array $over = []): void
    {
        Http::fake(["ifsc.razorpay.com/{$ifsc}" => Http::response($over + [
            'BANK' => 'State Bank of India', 'BRANCH' => 'KOLKATA MAIN', 'CITY' => 'KOLKATA', 'IFSC' => $ifsc,
        ])]);
    }

    /** What the browser does as the seller leaves the box. */
    private function leaveIfsc(Testable $form, string $ifsc): Testable
    {
        return $form->set('form.ifsc', $ifsc)->call('lookUpIfsc');
    }

    /** @param  array<string, string>  $over */
    private function form(array $over = []): Testable
    {
        $form = Livewire::actingAs($this->owner)->test(BankDetailsForm::class);

        foreach ([
            'account_holder' => 'Smoke Kitchen LLP',
            'account_number' => self::NUMBER,
            'account_number_confirmation' => self::NUMBER,
            ...$over,
        ] as $key => $value) {
            $form->set("form.{$key}", $value);
        }

        return $form;
    }
}
