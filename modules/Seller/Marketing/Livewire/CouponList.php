<?php

declare(strict_types=1);

namespace Modules\Seller\Marketing\Livewire;

use App\Actions\Coupon\Data\CouponData;
use App\Actions\Coupon\DeleteCouponAction;
use App\Actions\Coupon\SaveCouponAction;
use App\Coupon\CouponRules;
use App\Enums\CouponAppliesTo;
use App\Enums\CouponType;
use App\Exceptions\DeleteBlockedException;
use App\Livewire\Crud\Concerns\WithCrudImport;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\Coupon;
use App\Repositories\Contracts\CouponRepositoryContract;
use App\Support\IstDate;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Modules\Seller\Shell\Concerns\StaysOnItsStore;
use Modules\Seller\Shell\CurrentStore;
use Modules\Seller\Shell\StoreCoupons;

/**
 * Marketing → Coupons: the store's own coupons. Every query and every row id
 * goes through CouponRepository's *ForSeller methods with the CurrentStore
 * id, so another store's coupon is never listed, opened or overwritten.
 *
 * Import upserts by code inside this store. Export columns match the import
 * columns, dates in dd/mm/yyyy hh:mm AM/PM, so a file can round-trip.
 */
#[Layout('cuba.layouts.master')]
final class CouponList extends DataTable
{
    use StaysOnItsStore, WithCrudImport;

    public function mount(): void
    {
        abort_unless(StoreCoupons::offered(app(CurrentStore::class)->orFail()), 404);

        parent::mount();
    }

    protected function tableQuery(): Builder
    {
        return app(CouponRepositoryContract::class)->queryForSeller($this->storeId());
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Coupons')
            ->columns([
                Column::view('image', 'Image', 'seller-marketing::coupon-thumb')->notExportable(),
                Column::text('code', 'Code')->sortable()->searchable(),
                Column::text('title', 'Title')->under('code')->searchable(),
                Column::badge('type', 'Type')->under('offer')->sortable(),
                Column::badge('applies_to', 'Applies to')->under('offer')->sortable(),
                Column::text('offer', 'Offer')->notExportable(),
                Column::number('percent_off', 'Percent off')->exportOnly(),
                Column::money('max_discount_paise', 'Max discount')->exportOnly(),
                Column::money('flat_off_paise', 'Flat off')->exportOnly(),
                Column::money('min_order_paise', 'Min order')->under('offer', 'Min order')->sortable(),
                Column::dateTime('starts_at', 'Starts')->sortable(),
                Column::dateTime('ends_at', 'Ends')->under('starts_at', 'to')->sortable(),
                Column::number('used_count', 'Used')->sortable(),
                Column::number('usage_limit', 'Limit')->under('used_count', 'of')->sortable(),
                Column::number('per_customer_limit', 'Per customer')->exportOnly(),
                Column::boolean('first_order_only', 'First order only')->exportOnly(),
                Column::boolean('is_active', 'Active')->sortable(),
                Column::dateTime('blocked_at', 'Blocked by ZooneOne')->under('is_active', 'Blocked')->sortable(),
                // Exported for reference; import ignores it (images are uploaded on the form).
                Column::text('image_path', 'Image path')->exportOnly(),
            ])
            ->filters([
                Filter::boolean('is_active', 'Active'),
                Filter::select('type', 'Type', CouponType::options()),
            ])
            ->rowActions([
                RowAction::edit(),
                RowAction::delete()->confirm('Delete this coupon?', 'This cannot be undone.', 'Delete'),
            ])
            ->defaultSort('ends_at', 'desc')
            ->searchPlaceholder('Code or title…')
            ->emptyMessage('No coupons yet. Create one to reward your customers.')
            ->createButton('New coupon', 'seller.coupon.create')
            ->exportAs('coupons')
            ->importable([
                'code', 'title', 'type', 'applies_to', 'percent_off', 'max_discount_rupees', 'flat_off_rupees',
                'min_order_rupees', 'starts_at', 'ends_at', 'usage_limit', 'per_customer_limit',
                'first_order_only', 'is_active',
            ])
            ->importSample(fn (): array => $this->sampleCoupons())
            ->importNotes([
                'code' => 'Code customers type: 4 to 20 letters and digits. An existing code updates that coupon.',
                'starts_at' => 'IST, dd/mm/yyyy hh:mm AM/PM.',
                'ends_at' => 'IST, dd/mm/yyyy hh:mm AM/PM, after the start.',
            ]);
    }

    protected function handleRowAction(string $key, int $id): void
    {
        $coupon = app(CouponRepositoryContract::class)->findForSeller($id, $this->storeId());

        abort_if($coupon === null, 404);

        match ($key) {
            'edit' => $this->redirectRoute('seller.coupon.edit', ['id' => $coupon->id], navigate: true),
            'delete' => $this->deleteCoupon($coupon),
        };
    }

    private function deleteCoupon(Coupon $coupon): void
    {
        try {
            app(DeleteCouponAction::class)->handle($this->storeId(), $coupon);
            session()->flash('success', "Coupon {$coupon->code} deleted.");
        } catch (DeleteBlockedException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    protected function importRules(): array
    {
        $flag = ['nullable', 'in:0,1,yes,no,true,false,Yes,No,TRUE,FALSE'];
        $rules = CouponRules::rules('', CouponRules::IMPORT_DATE_TIME);
        $rules['code'] = ['required', 'string', 'regex:/^[A-Za-z0-9]{4,20}$/'];
        // Optional in a file: a blank cell means both.
        $rules['applies_to'] = ['nullable', 'in:'.implode(',', CouponAppliesTo::values())];

        return $rules + ['first_order_only' => $flag, 'is_active' => $flag];
    }

    protected function importMessages(): array
    {
        return CouponRules::messages();
    }

    /** A row whose code exists in this store updates that coupon. */
    protected function persistImportRows(array $rows): int
    {
        $repo = app(CouponRepositoryContract::class);
        $save = app(SaveCouponAction::class);
        $storeId = $this->storeId();

        foreach ($rows as $row) {
            $data = CouponData::fromArray($row);
            $save->handle($storeId, $data, $repo->findByCodeForSeller($data->code, $storeId));
        }

        return count($rows);
    }

    public function render(): View
    {
        return parent::render()->layoutData([
            'pageTitle' => 'Coupons',
            'breadcrumbs' => [['label' => 'Marketing'], ['label' => 'Coupons']],
        ]);
    }

    /** @return list<array<string, string>> Two valid coupons, dated from today. */
    private function sampleCoupons(): array
    {
        $start = IstDate::now()->addDay()->startOfDay();
        $end = $start->addDays(30)->setTime(23, 59);
        $appliesTo = StoreCoupons::appliesTo(app(CurrentStore::class)->orFail())->value;
        $dates = ['starts_at' => $start->format(CouponRules::IMPORT_DATE_TIME), 'ends_at' => $end->format(CouponRules::IMPORT_DATE_TIME)];

        return [
            ['code' => 'DIWALI20', 'title' => '20% off up to Rs 100', 'type' => 'percent', 'applies_to' => $appliesTo, 'percent_off' => '20',
                'max_discount_rupees' => '100', 'min_order_rupees' => '499', 'usage_limit' => '500', 'per_customer_limit' => '1',
                'first_order_only' => 'no', 'is_active' => 'yes', ...$dates],
            ['code' => 'WELCOME50', 'title' => 'Rs 50 off your first order', 'type' => 'flat', 'applies_to' => $appliesTo, 'flat_off_rupees' => '50',
                'min_order_rupees' => '299', 'per_customer_limit' => '1', 'first_order_only' => 'yes', 'is_active' => 'yes', ...$dates],
        ];
    }

    private function storeId(): int
    {
        return (int) app(CurrentStore::class)->orFail()->id;
    }
}
