<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Wallet\SaveBankAccountAction;
use App\Models\SellerBankAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Wallet\Livewire\BankAccountList;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Smoke\Concerns\BuildsAWallet;
use Tests\TestCase;

/**
 * Admin → Bank accounts search. The seller's name sits two relations away
 * (account.owner.name), so it also proves the shared table's nested search.
 *
 *   php artisan test --filter=BankAccountSearchSmokeTest
 */
final class BankAccountSearchSmokeTest extends TestCase
{
    use BuildsAWallet, RefreshDatabase;

    private SellerBankAccount $rivalAccount;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('smoke-bank-search');
        $this->saveBank();

        $this->rivalAccount = app(SaveBankAccountAction::class)->handle($this->makeRivalStore('smoke-bank-search'), [
            'account_holder' => 'Second Holder',
            'account_number' => '998877665544',
            'ifsc' => 'HDFC0004321',
            'bank_name' => 'HDFC Bank',
            'upi_id' => null,
        ]);
    }

    /** @return array<string, array{string}> */
    public static function termsForTheRival(): array
    {
        return [
            'seller owner name' => ['rival sell'],
            'account holder' => ['Second Hold'],
            'IFSC' => ['HDFC0004'],
        ];
    }

    #[DataProvider('termsForTheRival')]
    public function test_a_search_finds_only_the_matching_account(string $term): void
    {
        $this->assertSame([$this->rivalAccount->id], $this->idsFor($term));
    }

    public function test_a_word_that_matches_nothing_gives_an_empty_list(): void
    {
        $this->assertCount(2, $this->idsFor(''));
        $this->assertSame([], $this->idsFor('zzz-no-such-seller'));
    }

    /** @return list<int> */
    private function idsFor(string $term): array
    {
        return Livewire::actingAs($this->marketplaceAdmin)->test(BankAccountList::class)
            ->set('search', $term)
            ->assertOk()
            ->viewData('rows')->pluck('id')->all();
    }
}
