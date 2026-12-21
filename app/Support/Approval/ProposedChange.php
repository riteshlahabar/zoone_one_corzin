<?php

declare(strict_types=1);

namespace App\Support\Approval;

/**
 * What item_change_requests.proposed holds: only the parts of a product that
 * differ from the live one. Every part is read through here, so a value of
 * another shape than expected is dropped, never passed on. The ids inside
 * are claims: the Actions look each one up under the product again.
 */
final readonly class ProposedChange
{
    /**
     * @param  array<string, mixed>  $fields  item column => new value
     * @param  array<int, string|list<string>>|null  $attributes  every attribute value; null when unchanged
     * @param  bool  $removeStale  the seller agreed to lose values that no longer apply
     * @param  list<string>|null  $photos  stored paths, cover first; null when unchanged
     * @param  array<int, array{label?: string, options?: array<int, int>, sku?: ?string, photos?: list<string>}>  $variants  live variation id => what changes
     * @param  list<array{key: string, label: string, options: array<int, int>, price_paise: int, compare_at_price_paise: ?int, sku: ?string, stock_qty: ?int, is_in_stock: bool, photos: list<string>}>  $newVariants
     */
    public function __construct(
        public array $fields = [],
        public ?array $attributes = null,
        public bool $removeStale = false,
        public ?array $photos = null,
        public array $variants = [],
        public array $newVariants = [],
    ) {}

    /** @param  array<mixed>  $stored */
    public static function fromArray(array $stored): self
    {
        $variants = [];
        foreach ((array) ($stored['variants'] ?? []) as $id => $entry) {
            if (is_array($entry) && ($clean = self::variantParts($entry)) !== []) {
                $variants[(int) $id] = $clean;
            }
        }

        $new = [];
        foreach ((array) ($stored['new_variants'] ?? []) as $entry) {
            if (is_array($entry) && preg_match('/\A[a-z0-9]{1,20}\z/', (string) ($entry['key'] ?? '')) === 1) {
                $new[] = [
                    'key' => (string) $entry['key'],
                    'label' => (string) ($entry['label'] ?? ''),
                    'options' => self::options($entry['options'] ?? []),
                    'price_paise' => max(0, (int) ($entry['price_paise'] ?? 0)),
                    'compare_at_price_paise' => isset($entry['compare_at_price_paise']) ? (int) $entry['compare_at_price_paise'] : null,
                    'sku' => isset($entry['sku']) ? (string) $entry['sku'] : null,
                    'stock_qty' => isset($entry['stock_qty']) ? max(0, (int) $entry['stock_qty']) : null,
                    'is_in_stock' => (bool) ($entry['is_in_stock'] ?? true),
                    'photos' => self::paths($entry['photos'] ?? []),
                ];
            }
        }

        return new self(
            // Only columns the admin is shown can ever be applied.
            fields: array_intersect_key((array) ($stored['fields'] ?? []), ApprovalRules::LABELS),
            attributes: is_array($stored['attributes'] ?? null) ? $stored['attributes'] : null,
            removeStale: (bool) ($stored['remove_stale'] ?? false),
            photos: is_array($stored['photos'] ?? null) ? self::paths($stored['photos']) : null,
            variants: $variants,
            newVariants: $new,
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return array_filter([
            'fields' => $this->fields,
            'attributes' => $this->attributes,
            'remove_stale' => $this->attributes !== null && $this->removeStale,
            'photos' => $this->photos,
            'variants' => $this->variants,
            'new_variants' => $this->newVariants,
        ], fn (mixed $part, string $key): bool => in_array($key, ['attributes', 'photos'], true)
            ? $part !== null
            : $part !== [] && $part !== false, ARRAY_FILTER_USE_BOTH);
    }

    /** @param  array<string, mixed>  $parts  constructor names => new values */
    public function with(array $parts): self
    {
        return new self(...[...get_object_vars($this), ...$parts]);
    }

    public function isEmpty(): bool
    {
        return $this->toArray() === [];
    }

    /** The same proposal, whatever order a database returned the JSON keys in. */
    public function equals(self $other): bool
    {
        return $this->signature() === $other->signature();
    }

    public function signature(): string
    {
        return (string) json_encode(self::sorted($this->toArray()));
    }

    /** @return list<string> every photo the proposal names, its variations' included */
    public function photoPaths(): array
    {
        return array_values(array_unique([
            ...($this->photos ?? []),
            ...array_merge([], ...array_map(fn (array $v): array => $v['photos'] ?? [], array_values($this->variants))),
            ...array_merge([], ...array_column($this->newVariants, 'photos')),
        ]));
    }

    /** @return array<string, mixed>|null */
    public function newVariant(string $key): ?array
    {
        foreach ($this->newVariants as $entry) {
            if ($entry['key'] === $key) {
                return $entry;
            }
        }

        return null;
    }

    /** @param  array<mixed>  $entry  @return array<string, mixed> */
    private static function variantParts(array $entry): array
    {
        return [
            ...(isset($entry['label']) ? ['label' => (string) $entry['label']] : []),
            ...(is_array($entry['options'] ?? null) ? ['options' => self::options($entry['options'])] : []),
            ...(array_key_exists('sku', $entry) ? ['sku' => $entry['sku'] === null ? null : (string) $entry['sku']] : []),
            ...(is_array($entry['photos'] ?? null) ? ['photos' => self::paths($entry['photos'])] : []),
        ];
    }

    /** @return array<int, int> */
    private static function options(mixed $options): array
    {
        $clean = [];
        foreach (is_array($options) ? $options : [] as $attributeId => $optionId) {
            $clean[(int) $attributeId] = (int) $optionId;
        }

        return $clean;
    }

    /** @return list<string> */
    private static function paths(mixed $paths): array
    {
        return array_values(array_filter(is_array($paths) ? $paths : [], fn (mixed $p): bool => is_string($p) && $p !== ''));
    }

    /** @param  array<mixed>  $value  @return array<mixed> */
    private static function sorted(array $value): array
    {
        if (! array_is_list($value)) {
            ksort($value);
        }

        return array_map(fn (mixed $v): mixed => is_array($v) ? self::sorted($v) : $v, $value);
    }
}
