<?php

declare(strict_types=1);

namespace App\Actions\Catalog\Data;

use App\Enums\DeliveryType;
use App\Enums\DisplayMode;
use App\Support\Money;
use Illuminate\Support\Str;

/** Validated input for creating or updating a vertical. */
final readonly class SuperCategoryData
{
    public function __construct(
        public string $name,
        public string $slug,
        public string $icon,
        public ?string $accentColour,
        public int $sortOrder,
        public bool $isActive,
        public DisplayMode $displayMode,
        public DeliveryType $deliveryType,
        public bool $requiresPrescription,
        public bool $allowsSubscription,
        public Money $minOrder,
        public string $handlerKey,
        public ?int $defaultCommissionSlabId,
    ) {}

    /** @param  array<string, mixed>  $input  Already validated by a Form Request or Livewire rules. */
    public static function fromArray(array $input): self
    {
        $name = trim((string) $input['name']);
        $slug = trim((string) ($input['slug'] ?? ''));

        return new self(
            name: $name,
            slug: Str::slug($slug !== '' ? $slug : $name),
            icon: trim((string) $input['icon']),
            accentColour: self::nullIfBlank($input['accent_colour'] ?? null),
            sortOrder: (int) ($input['sort_order'] ?? 0),
            isActive: (bool) ($input['is_active'] ?? true),
            displayMode: DisplayMode::from((string) $input['display_mode']),
            deliveryType: DeliveryType::from((string) $input['delivery_type']),
            requiresPrescription: (bool) ($input['requires_prescription'] ?? false),
            allowsSubscription: (bool) ($input['allows_subscription'] ?? false),
            minOrder: Money::fromRupees($input['min_order_rupees'] ?? 0),
            handlerKey: trim((string) ($input['handler_key'] ?? '')) ?: 'generic',
            defaultCommissionSlabId: self::intOrNull($input['default_commission_slab_id'] ?? null),
        );
    }

    /** @return array<string, mixed> Column values for the model. */
    public function toAttributes(): array
    {
        return [
            'name' => $this->name,
            'slug' => $this->slug,
            'icon' => $this->icon,
            'accent_colour' => $this->accentColour,
            'sort_order' => $this->sortOrder,
            'is_active' => $this->isActive,
            'display_mode' => $this->displayMode->value,
            'delivery_type' => $this->deliveryType->value,
            'requires_prescription' => $this->requiresPrescription,
            'allows_subscription' => $this->allowsSubscription,
            'min_order_paise' => $this->minOrder->toPaise(),
            'handler_key' => $this->handlerKey,
            'default_commission_slab_id' => $this->defaultCommissionSlabId,
        ];
    }

    private static function nullIfBlank(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private static function intOrNull(mixed $value): ?int
    {
        return ($value === null || $value === '') ? null : (int) $value;
    }
}
