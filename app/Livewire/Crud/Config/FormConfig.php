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

    /**
     * @param  list<Field>  $fields
     * @param  string|null  $description  One line under the section title.
     * @param  string|null  $icon  A Font Awesome class, e.g. "fa-solid fa-tag".
     */
    public function section(?string $title, array $fields, ?string $description = null, ?string $icon = null): self
    {
        $this->sections[] = ['title' => $title, 'fields' => $fields, 'description' => $description, 'icon' => $icon];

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

    /**
     * A view rendered below the form card and outside the <form>, for a
     * related panel with its own buttons (e.g. an item's variants).
     *
     * @var array{view: string, data: array<string, mixed>}|null
     */
    public ?array $after = null;

    /** @param  array<string, mixed>  $data */
    public function after(string $view, array $data = []): self
    {
        $this->after = ['view' => $view, 'data' => $data];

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
