<?php

declare(strict_types=1);

namespace App\Search;

use App\Models\Category;

/** Every category's name with its marketplace category's, matched in PHP: one small query serves all result groups. */
final class SearchCategories
{
    /** @param  array<int, string>  $texts  category id => folded names */
    private function __construct(private readonly array $texts) {}

    /** @param  iterable<Category>  $categories  with id, name and parent_id */
    public static function of(iterable $categories): self
    {
        $byId = [];

        foreach ($categories as $category) {
            $byId[(int) $category->id] = $category;
        }

        return new self(array_map(fn (Category $c): string => SearchText::join($c->name, $byId[(int) $c->parent_id]?->name ?? null), $byId));
    }

    public function text(int|string|null ...$ids): string
    {
        return implode(' | ', array_filter(array_map(fn (int|string|null $id): string => $this->texts[(int) $id] ?? '', array_unique($ids))));
    }

    /** Its own name alone. */
    public function name(int|string|null $id): string
    {
        return explode(' | ', $this->text($id))[0];
    }

    /** The name of the marketplace category above it, empty for one that is itself at the top. */
    public function marketplace(int|string|null $id): string
    {
        return explode(' | ', $this->text($id))[1] ?? '';
    }

    /** @return list<int> the categories found by any of the words */
    public function idsFor(SearchQuery $query): array
    {
        return array_keys(array_filter($this->texts, function (string $text) use ($query): bool {
            foreach ($query->words as $word) {
                if ($word->strengthIn($text) !== null) {
                    return true;
                }
            }

            return false;
        }));
    }
}
