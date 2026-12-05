<?php

declare(strict_types=1);

namespace App\Livewire\Crud\Config;

/**
 * A form screen declares its sections and fields here; it writes no markup.
 */
final class FormConfig
{
    /** @var list<array{title: ?string, fields: list<Field>}> */
    public array $sections = [];

    public string $submitLabel = 'Save';

    public ?string $cancelRoute = null;

    /** @var array<string, mixed> Route parameters, for a form that belongs to a parent record. */
    public array $cancelParams = [];

    public ?string $subtitle = null;

    private function __construct(public readonly string $title) {}

    public static function make(string $title): self
    {
        return new self($title);
    }

    /** @param  list<Field>  $fields */
    public function section(?string $title, array $fields): self
    {
        $this->sections[] = ['title' => $title, 'fields' => $fields];

        return $this;
    }

    /** @param  list<Field>  $fields */
    public function fields(array $fields): self
    {
        return $this->section(null, $fields);
    }

    public function submitLabel(string $label): self
    {
        $this->submitLabel = $label;

        return $this;
    }

    /** @param  array<string, mixed>  $params */
    public function cancelRoute(string $route, array $params = []): self
    {
        $this->cancelRoute = $route;
        $this->cancelParams = $params;

        return $this;
    }

    public function subtitle(string $subtitle): self
    {
        $this->subtitle = $subtitle;

        return $this;
    }

    /** @return list<Field> */
    public function allFields(): array
    {
        $fields = [];

        foreach ($this->sections as $section) {
            foreach ($section['fields'] as $field) {
                $fields[] = $field;
            }
        }

        return $fields;
    }

    /**
     * Field order, used to decide which invalid field is "first" on screen.
     *
     * @return list<string>
     */
    public function fieldOrder(): array
    {
        return array_map(fn (Field $f) => $f->key, $this->allFields());
    }

    public function findField(string $key): ?Field
    {
        foreach ($this->allFields() as $field) {
            if ($field->key === $key) {
                return $field;
            }
        }

        return null;
    }
}
