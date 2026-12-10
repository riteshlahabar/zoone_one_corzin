<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\CmsBody;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** One admin-written page at /page/{slug}. */
#[Fillable(['title', 'slug', 'body', 'is_published'])]
class CmsPage extends Model
{
    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    /** The body as safe HTML — the only way a view may print it. */
    public function safeBody(): string
    {
        return CmsBody::render((string) $this->body);
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }
}
