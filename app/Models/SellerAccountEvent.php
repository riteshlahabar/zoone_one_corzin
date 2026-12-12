<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SellerEvent;
use App\Enums\SellerEventActor;
use App\Support\SellerHistory\SellerEventDetails;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * One entry in a seller's account history. Written only by
 * RecordSellerEventAction; append-only, so updates and deletes are refused.
 */
#[Fillable(['seller_account_id', 'seller_id', 'event', 'actor_type', 'actor_user_id', 'reason', 'meta', 'created_at'])]
class SellerAccountEvent extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'event' => SellerEvent::class,
            'actor_type' => SellerEventActor::class,
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Seller account history is append-only.'));
        static::deleting(fn () => throw new LogicException('Seller account history is append-only.'));
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    /** "By whom" — the admin's name, "System" or "Seller". */
    protected function actorLabel(): Attribute
    {
        return Attribute::get(fn (): string => $this->actor_type === SellerEventActor::Admin
            ? ($this->actor?->name ?? 'Admin')
            : $this->actor_type->label());
    }

    protected function details(): Attribute
    {
        return Attribute::get(fn (): string => SellerEventDetails::describe($this->meta ?? []));
    }
}
