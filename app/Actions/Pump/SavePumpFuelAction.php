<?php

declare(strict_types=1);

namespace App\Actions\Pump;

use App\Actions\Pump\Data\PumpFuelData;
use App\Enums\PumpDetail;
use App\Exceptions\PumpRefusedException;
use App\Models\PumpFuel;
use App\Pump\PumpOwner;
use App\Repositories\Contracts\PumpDetailRepositoryContract;
use App\Support\IstDate;
use App\Support\Money;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Adds or edits the price of one fuel at one pump; a pump has one row per fuel.
 * The time of the price is set here whenever the price itself changes.
 */
final class SavePumpFuelAction
{
    public const MIN_PRICE_PAISE = 100;

    public const MAX_PRICE_PAISE = 999_999;

    public function __construct(private readonly PumpDetailRepositoryContract $details) {}

    /**
     * @param  ?int  $id  null adds one
     *
     * @throws PumpRefusedException on `fuel` or `price`
     */
    public function handle(PumpOwner $owner, PumpFuelData $data, ?int $id = null): PumpFuel
    {
        if ($data->pricePaise < self::MIN_PRICE_PAISE || $data->pricePaise > self::MAX_PRICE_PAISE) {
            throw new PumpRefusedException(self::priceRange(), 'price');
        }

        $fuel = $id === null ? new PumpFuel($owner->attributes()) : $this->details->find(PumpDetail::Fuel, $owner, $id)
            ?? throw new PumpRefusedException('This fuel price no longer exists.', 'fuel');

        $newPrice = ! $fuel->exists || (int) $fuel->price_paise !== $data->pricePaise;
        $fuel->fill([
            'fuel' => $data->fuel,
            'price_paise' => $data->pricePaise,
            'is_available' => $data->isAvailable,
            ...($newPrice ? ['priced_at' => IstDate::now()] : []),
        ]);

        try {
            $fuel->save();
        } catch (UniqueConstraintViolationException) {
            throw new PumpRefusedException("You already have a price for {$data->fuel->label()}. Edit that one instead.", 'fuel');
        }

        return $fuel;
    }

    public static function priceRange(): string
    {
        return 'Enter a price from '.Money::fromPaise(self::MIN_PRICE_PAISE)->format().' to '.Money::fromPaise(self::MAX_PRICE_PAISE)->format().'.';
    }
}
