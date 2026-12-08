<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\IstDate;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A customer's question to one provider about one service. `reply` and
 * `replied_at` are not fillable: only ReplyToEnquiryAction writes them.
 */
#[Fillable(['customer_id', 'seller_id', 'item_id', 'message'])]
class Enquiry extends Model
{
    protected function casts(): array
    {
        return ['replied_at' => 'datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function isAnswered(): bool
    {
        return $this->replied_at !== null;
    }

    public function askedOn(): string
    {
        return IstDate::dateTime($this->created_at);
    }
}
