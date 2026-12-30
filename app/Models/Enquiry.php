<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\IstDate;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A customer's question to one store: about one of its services, or to a petrol
 * pump or trader itself. `reply` and `replied_at` are not fillable: only
 * ReplyToEnquiryAction writes them.
 */
#[Fillable(['customer_id', 'seller_id', 'item_id', 'trader_product_id', 'quantity', 'grade', 'place', 'message'])]
class Enquiry extends Model
{
    /** What a trader's enquiry without one product is about. */
    public const OTHER_PRODUCTS = 'Other / Multiple products';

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

    public function traderProduct(): BelongsTo
    {
        return $this->belongsTo(TraderProduct::class);
    }

    public function isAnswered(): bool
    {
        return $this->replied_at !== null;
    }

    public function askedOn(): string
    {
        return IstDate::dateTime($this->created_at);
    }

    /** Whether it asks a trader for a quantity of something. */
    public function isForTrader(): bool
    {
        return $this->quantity !== null;
    }

    /** `product_label`: the product a trader was asked about, in words. */
    protected function productLabel(): Attribute
    {
        return Attribute::get(fn (): string => $this->traderProduct?->name ?? self::OTHER_PRODUCTS);
    }

    /** What was asked, on one line: "Red Onion · 500 kg · Premium · Pune · Packed in bags". */
    public function summary(): string
    {
        return $this->isForTrader()
            ? implode(' · ', array_filter([$this->product_label, $this->quantity, $this->grade, $this->place, $this->message], filled(...)))
            : (string) $this->message;
    }
}
