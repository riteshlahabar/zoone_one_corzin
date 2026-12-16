<?php

declare(strict_types=1);

namespace Modules\Admin\Customer\Livewire;

use App\Actions\Customer\AllowCustomerSignInAction;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\Booking;
use App\Models\Order;
use App\Models\User;
use App\Repositories\Contracts\CustomerRepositoryContract;
use App\Repositories\Contracts\CustomerReturnRepositoryContract;
use App\Repositories\Contracts\OrderRepositoryContract;
use App\Support\ReturnStreak;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/**
 * Menu 9 — one customer: their order history and their returns.
 *
 * A DataTable, because the history *is* the screen — and that gives the
 * operator the kit's filters, pagination and CSV / XLSX / XLS export over one
 * customer's orders, which is what a support query actually needs.
 *
 * The history comes from OrderRepository::historyQuery(), the same method the
 * customer's own screen uses, so admin and customer are never shown different
 * sets of orders.
 *
 * A customer cannot be blocked. The one account action is the way back for an
 * account blocked before that rule.
 */
#[Layout('cuba.layouts.master')]
class CustomerDetail extends DataTable
{
    public int $customerId = 0;

    /**
     * Optional only so this stays a legal override of the kit's own mount():
     * PHP refuses a child that adds a required parameter. The route always
     * supplies it, so a null id is a 404 like any account that is not there.
     */
    public function mount(?int $id = null): void
    {
        $this->customerId = (int) $id;

        abort_if($id === null || $this->customer() === null, 404);

        parent::mount();
    }

    protected function tableQuery(): Builder
    {
        return app(OrderRepositoryContract::class)->historyQuery($this->customerId);
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Order history')
            ->columns([
                Column::text('order_number', 'Order')->sortable()->searchable(),
                Column::text('seller.store_name', 'Store')->searchable(),
                Column::badge('status', 'Stage')->wordedBy(fn (Order $order): string => $order->statusLabel())->sortable(),
                Column::text('delivery_type', 'Fulfilment'),
                Column::money('grand_total_paise', 'Paid')->sortable(),
                Column::dateTime('placed_at', 'Placed')->sortable(),
            ])
            ->filters([Filter::dateRange('placed_at', 'Placed')])
            ->rowActions([RowAction::view('Open order')])
            ->defaultSort('id', 'desc')
            ->searchPlaceholder('Order number or store…')
            ->emptyMessage('This account has never placed an order.')
            ->exportAs('customer-'.$this->customerId.'-orders');
    }

    public function render(): View
    {
        $customer = $this->customerOrFail();
        $config = $this->tableConfig();

        return view('admin::customer.detail', [
            'customer' => $customer,
            'config' => $config,
            'rows' => $this->rows($config),
            'returns' => app(CustomerReturnRepositoryContract::class)->historyQuery((int) $customer->id)
                ->paginate(10, pageName: 'returnsPage'),
            'returnStreak' => app(ReturnStreak::class)->forCustomer((int) $customer->id),
            // Point 83: the customer's service bookings beside the orders.
            'bookings' => Booking::query()->with('seller:id,store_name')
                ->where('customer_id', $customer->id)->latest('id')->limit(25)->get(),
        ])->layoutData([
            'pageTitle' => $customer->name,
            'breadcrumbs' => [
                ['label' => 'Customers', 'route' => 'admin.customer.index'],
                ['label' => $customer->name],
            ],
        ]);
    }

    /** For an account blocked earlier. On any other account it changes nothing. */
    public function allowSignIn(): void
    {
        $customer = app(AllowCustomerSignInAction::class)->handle($this->customerOrFail());

        session()->flash('success', "{$customer->name} can sign in again.");
    }

    /** The history explains an order; the order console is where it is worked. */
    protected function handleRowAction(string $key, int $id): void
    {
        if ($key === 'view') {
            $this->redirectRoute('admin.order.show', ['id' => $id], navigate: true);
        }
    }

    public function customerOrFail(): User
    {
        $customer = $this->customer();

        abort_if($customer === null, 404);

        return $customer;
    }

    /**
     * Scoped to UserRole::Customer in the repository, so a seller's or an
     * admin's id posted at this route is a 404 rather than an account this
     * screen could act on.
     */
    private function customer(): ?User
    {
        return app(CustomerRepositoryContract::class)->find($this->customerId);
    }
}
