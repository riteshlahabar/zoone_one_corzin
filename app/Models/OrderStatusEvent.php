<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One step in an order's history. Written only by ChangesOrderStatus::write(),
 * never by a screen; append-only, so there is no updated_at.
 */
#[Fillable(['from_status', 'to_status', 'actor', 'reason', 'created_at'])]
class OrderStatusEvent extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'from_status' => OrderStatus::class,
            'to_status' => OrderStatus::class,
            'actor' => OrderActor::class,
            'created_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
