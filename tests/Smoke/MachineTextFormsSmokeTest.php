<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\Livewire;
use Modules\Seller\Account\Livewire\BankDetailsForm;
use Modules\Seller\Booking\Livewire\ServicePackages;
use Modules\Seller\Catalog\Livewire\ItemVariants;
use Modules\Seller\Store\Livewire\StoreHolidays;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionProperty;
use Tests\Smoke\Concerns\OpensEveryScreen;
use Tests\TestCase;
use Throwable;

/**
 * A refused form names its fields in words: never "The form.business type
 * field". Every button of every form is pressed three times, with the form
 * empty, with far too much text and with a number below zero.
 *
 *   php artisan test --filter=MachineText
 */
final class MachineTextFormsSmokeTest extends TestCase
{
    use OpensEveryScreen, RefreshDatabase;

    private const ANSWERS = [null, '-5', 'too long'];

    /** Messages read by the pass, so a broken harness cannot pass in silence. */
    private int $messages = 0;

    public function test_admin_forms_answer_in_words(): void
    {
        $this->pressAll('admin.', $this->marketplaceAdmin);
        $this->assertGreaterThan(200, $this->messages);
        $this->assertOnlyWords();
    }

    public function test_seller_forms_answer_in_words(): void
    {
        $this->pressAll('seller.', $this->owner);
        $this->pressAll('seller.service', $this->providerOwner);
        $this->pressAll('seller.booking', $this->providerOwner);
        $this->pressAll('seller.table-booking', $this->restaurantOwner);
        $this->pressAll('seller.lodging', $this->lodgeOwner);
        $this->pressAll('seller.trader', $this->traderOwner);
        $this->press(BankDetailsForm::class, [], $this->owner);
        $this->press(StoreHolidays::class, [], $this->owner);
        $this->press(ItemVariants::class, ['itemId' => $this->item->id], $this->owner);
        $this->press(ServicePackages::class, ['serviceId' => $this->service->id], $this->providerOwner);
        $this->assertGreaterThan(200, $this->messages);
        $this->assertOnlyWords();
    }

    public function test_customer_and_sign_in_forms_answer_in_words(): void
    {
        $this->pressAll('customer.', $this->customer);

        foreach (['admin.login', 'seller.login', 'seller.register', 'seller.password', 'customer.login'] as $prefix) {
            $this->pressAll($prefix, null);
        }

        $this->assertGreaterThan(80, $this->messages);
        $this->assertOnlyWords();
    }

    private function pressAll(string $prefix, ?User $user): void
    {
        foreach ($this->screens($prefix) as $route) {
            $class = $this->componentOf($route);

            $params = $class === null ? null : $this->openableParams($route, $user);

            if ($params !== null) {
                $this->press($class, $params, $user);
            }
        }
    }

    /** @param  array<string, mixed>  $params */
    private function press(string $class, array $params, ?User $user): void
    {
        foreach ($this->buttons($class) as $button) {
            foreach (self::ANSWERS as $answer) {
                // Each press starts from the same rows, whatever it changed.
                DB::beginTransaction();

                try {
                    $user === null ? auth()->logout() : $this->actingAs($user);
                    $screen = Livewire::test($class, $params);
                    $answer === null ?: $this->fill($screen, $answer === '-5' ? '-5' : str_repeat('x', 6000));
                    $screen->call($button);
                    $errors = $screen->errors()->all();
                    $this->messages += count($errors);
                    $this->read("{$class}::{$button}", implode(' | ', $errors).' | '.session('error').' | '.session('success'));
                } catch (Throwable) {
                    // Refused outright: there is no message on the form to read.
                } finally {
                    DB::rollBack();
                }
            }
        }
    }

    /** @return list<string> The component's own actions that need no argument. */
    private function buttons(string $class): array
    {
        $methods = array_filter(
            (new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC),
            fn (ReflectionMethod $method): bool => ! $method->isStatic() && $this->needsNothing($method)
                && preg_match('#[/\\\\](modules|app)[/\\\\]#', (string) $method->getFileName()) === 1
                && preg_match('/^(__|render|mount|boot|rules|messages|updated|hydrate|toggle|close|clear|download|export|logout)/', $method->name) !== 1,
        );

        return array_values(array_map(fn (ReflectionMethod $method): string => $method->name, $methods));
    }

    /** An Action the container hands over is not an argument the browser sends. */
    private function needsNothing(ReflectionMethod $method): bool
    {
        foreach ($method->getParameters() as $parameter) {
            $type = $parameter->getType();

            if (! $parameter->isOptional() && ! ($type instanceof ReflectionNamedType && ! $type->isBuiltin())) {
                return false;
            }
        }

        return true;
    }

    private function fill(mixed $screen, string $answer): void
    {
        $component = $screen->instance();

        foreach ((new ReflectionClass($component))->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            if ($property->isStatic() || $property->getDeclaringClass()->name === Component::class || ! $property->isInitialized($component)) {
                continue;
            }

            $value = $property->getValue($component);

            if (is_string($value)) {
                rescue(fn () => $screen->set($property->name, $answer), report: false);
            } elseif ($property->name === 'form' || $property->name === 'variant') {
                foreach ($value as $key => $cell) {
                    is_bool($cell) || is_array($cell) ?: rescue(fn () => $screen->set("{$property->name}.{$key}", $answer), report: false);
                }
            }
        }
    }
}
