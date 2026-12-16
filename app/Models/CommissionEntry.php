<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CommissionStage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One row of the commission ledger: an order or a service booking, read the
 * same way. There is no such table: CommissionLedgerRepository builds the rows
 * from both, and nothing is ever saved here. Money is already integer paise.
 */
class CommissionEntry extends Model
{
    protected $table = 'commission_entries';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'stage' => CommissionStage::class,
            'dated_at' => 'datetime',
            'grand_total_paise' => 'integer',
            'commission_paise' => 'integer',
            'seller_payout_paise' => 'integer',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }
}
