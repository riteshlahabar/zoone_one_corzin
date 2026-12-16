<?php

declare(strict_types=1);

namespace Modules\Admin\Seller\Livewire;

use App\Actions\Seller\SetSellerCommissionAction;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\CommissionSlab;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Support\IstDate;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;

/**
 * Menu 3 — a per-seller commission override. Every save is a new slab row with
 * its own effective_from; the shared vertical slab is never edited here, so
 * historical earnings keep the rate they were snapshotted with.
 */
#[Layout('cuba.layouts.master')]
class SellerCommissionForm extends ResourceForm
{
    public int $sellerId;

    public string $storeName = '';

    public function mount(int $id): void
    {
        $seller = app(SellerRepositoryContract::class)->find($id);
        abort_if($seller === null, 404);

        $this->sellerId = $seller->id;
        $this->storeName = $seller->store_name;
        $this->form = $this->blankForm();

        $current = $this->effectiveSlab();

        // Pre-filled from whatever is in force now, so a small change is a small edit.
        $this->fillForm([
            'rate_percent' => $current === null ? '' : number_format($current->rate_bps / 100, 2, '.', ''),
            'flat_fee_rupees' => $current === null ? '0.00' : $current->flatFee()->toRupees(),
            'effective_from' => IstDate::today()->format(IstDate::INPUT_DATE),
        ]);
    }

    protected function formConfig(): FormConfig
    {
        return FormConfig::make("Commission override — {$this->storeName}")
            ->subtitle('A special rate for this store only. It replaces the business type default from its start date.')
            ->section('In force now', [
                Field::view('summary', 'Current commission', 'admin::seller.commission-summary'),
            ])
            ->section('New override', [
                Field::number('rate_percent', 'Commission rate')->required()->width(4)
                    ->suffix('%')
                    ->step('0.01')
                    ->placeholder('10.00')
                    ->hint('A percentage of each sale, with up to two decimals, such as 10 or 7.50.'),
                Field::money('flat_fee_rupees', 'Flat fee per order')->required()->width(4)
                    ->hint('Charged on top of the rate. Enter 0 for none.'),
                Field::date('effective_from', 'Effective from')->required()->width(4)
                    ->hint('Today or later. The current special rate ends when this one starts.'),
            ])
            ->submitLabel('Save override')
            ->cancelRoute('admin.seller.review', ['id' => $this->sellerId]);
    }

    protected function rules(): array
    {
        return [
            'form.rate_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'form.flat_fee_rupees' => ['required', 'numeric', 'min:0', 'max:999999'],
            'form.effective_from' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'form.rate_percent.required' => 'Enter the commission rate as a percentage, for example 10.00.',
            'form.rate_percent.numeric' => 'The commission rate must be a percentage, for example 12.5.',
            'form.rate_percent.max' => 'A commission rate above 100% would charge more than the order is worth.',
            'form.flat_fee_rupees.required' => 'Enter a flat fee in rupees, or 0 if there is none.',
            'form.flat_fee_rupees.numeric' => 'The flat fee must be an amount in rupees, like 5.00.',
            'form.effective_from.required' => 'Choose the date this rate starts applying.',
            'form.effective_from.date_format' => 'Pick the date from the calendar.',
            'form.effective_from.after_or_equal' => 'An override starts today or later — it never reprices past orders.',
        ];
    }

    protected function persist(): ?string
    {
        $seller = app(SellerRepositoryContract::class)->find($this->sellerId);

        if ($seller === null) {
            $this->addError('form.rate_percent', 'This store no longer exists.');

            return null;
        }

        $slab = app(SetSellerCommissionAction::class)->handle(
            seller: $seller,
            rateBps: $this->rateBps(),
            flatFee: Money::fromRupees((string) $this->form['flat_fee_rupees']),
            effectiveFrom: $this->effectiveFrom(),
            by: auth()->user(),
        );

        session()->flash(
            'success',
            "\"{$seller->store_name}\" now pays {$slab->ratePercent()} from "
            .IstDate::date($slab->effective_from).'.',
        );

        return route('admin.seller.review', ['id' => $this->sellerId]);
    }

    /** Percent typed by a human, held as basis points so the rate is never a float. */
    private function rateBps(): int
    {
        return (int) round((float) $this->form['rate_percent'] * 100);
    }

    /**
     * The calendar day the override opens. Validated as Y-m-d before this runs,
     * and kept in IST because effective_from is a date column, not an instant.
     */
    private function effectiveFrom(): CarbonImmutable
    {
        return IstDate::parseDate((string) $this->form['effective_from']) ?? IstDate::today();
    }

    /** The slab a new order would snapshot today. */
    public function effectiveSlab(): ?CommissionSlab
    {
        return $this->effectiveCommission()['slab'];
    }

    /** @return array{slab: ?CommissionSlab, source: string} That slab and where it comes from. Read by the summary partial. */
    public function effectiveCommission(): array
    {
        $seller = app(SellerRepositoryContract::class)->find($this->sellerId);

        return $seller === null
            ? ['slab' => null, 'source' => '']
            : app(SellerRepositoryContract::class)->commissionWithSource($seller);
    }

    /** @return list<array{category: string, slab: ?CommissionSlab, source: string, label: string}> */
    public function commissionByCategory(): array
    {
        $seller = app(SellerRepositoryContract::class)->find($this->sellerId);

        return $seller === null ? [] : app(SellerRepositoryContract::class)->commissionByCategory($seller);
    }

    /** @return Collection<int, CommissionSlab> Past and future overrides, newest first. */
    public function overrides(): Collection
    {
        $seller = app(SellerRepositoryContract::class)->find($this->sellerId);

        return $seller === null
            ? collect()
            : app(SellerRepositoryContract::class)->commissionOverrides($seller);
    }
}
