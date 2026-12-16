<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Consolidated requirements 10: a simple support ticket a customer or a seller
 * raises and admin answers. Status: open (waiting on ZooneOne), answered
 * (waiting on the person), closed.
 */
#[Fillable(['reference', 'user_id', 'raised_as', 'seller_id', 'subject'])]
class SupportTicket extends Model
{
    public const OPEN = 'open';

    public const ANSWERED = 'answered';

    public const CLOSED = 'closed';

    public const STATUSES = [self::OPEN => 'Open', self::ANSWERED => 'Answered', self::CLOSED => 'Closed'];

    protected $attributes = ['status' => self::OPEN];

    protected function casts(): array
    {
        return ['closed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SupportTicketMessage::class)->orderBy('id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    /** Column words for the ticket list and its export. */
    protected function statusText(): Attribute
    {
        return Attribute::get(fn (): string => $this->statusLabel());
    }

    protected function raisedAsLabel(): Attribute
    {
        return Attribute::get(fn (): string => ucfirst((string) $this->raised_as));
    }

    public function isClosed(): bool
    {
        return $this->status === self::CLOSED;
    }
}
