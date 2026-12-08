<?php

declare(strict_types=1);

namespace Modules\Admin\Setting\Livewire;

use App\Models\SuperCategory;
use App\Payment\Contracts\PaymentGateway;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\MailSettingRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Menu 11 — where every operational setting actually lives, and what it is set
 * to right now. **Read-only, on purpose.**
 *
 * The menu was specced as "fee rules, tax rates, min order, encrypted keys".
 * Three of those four already have a home, and the fourth does not exist:
 *
 *   - **Minimum order** is a column on `super_categories` and on `sellers`,
 *     each with its own edit screen. A platform-wide copy would be a third
 *     number that could disagree with both.
 *   - **Delivery fee** is a column on `sellers`, because in v1 the store that
 *     charges it is the store that drives — see DeliveryFeeCalculator.
 *   - **Gateway keys** are read from `.env` through `config/payment.php`.
 *     Nothing writes them from a browser and nothing displays them; this
 *     screen reports only whether the driver is configured.
 *   - **Tax rates** have nothing to configure. There is no tax column on an
 *     order or a line: prices are tax-inclusive, which CartPricer,
 *     OrderTotals and the storefront all state. A rate stored here would be a
 *     number no code reads.
 *
 * So this screen is a map rather than a form, and a generic `settings`
 * key-value table was not built — that would be the speculative schema
 * CLAUDE.md forbids. Every row links to the screen that owns the value.
 *
 * **Mail, added 08-12-2026, is the one row with a form of its own.** Outgoing
 * SMTP had no home at all, and email OTP login depends on it, so it got a
 * named table and `admin.setting.mail` — not a generic settings bag. Why mail
 * is configurable from a browser when the gateway keys are not is argued in
 * the create_mail_settings_table migration.
 */
#[Layout('cuba.layouts.master')]
class SystemSettings extends Component
{
    public function render(): View
    {
        return view('admin::setting.index', [
            'gateway' => app(PaymentGateway::class),
            'configuredDriver' => (string) config('payment.driver'),
            'verticals' => $this->verticals(),
            'storeCount' => app(SellerRepositoryContract::class)->query()->count(),
            // Mail is the one setting on this page that has a form behind it,
            // so the row reports its state and links to it rather than naming
            // an environment variable.
            'mail' => app(MailSettingRepositoryContract::class)->current(),
        ])->layoutData([
            'pageTitle' => 'System settings',
            'breadcrumbs' => [['label' => 'System settings']],
        ]);
    }

    /**
     * Every vertical with the two settings it carries, so an operator can see
     * all of them at once before clicking into one.
     *
     * @return Collection<int, SuperCategory>
     */
    private function verticals(): Collection
    {
        return app(CatalogRepositoryContract::class)
            ->superCategoryQuery()
            ->orderBy('sort_order')
            ->get();
    }
}
