<?php

declare(strict_types=1);

namespace Modules\Customer\Order\Livewire\Concerns;

use App\Actions\Refund\RequestRefundAction;
use App\Enums\RefundReason;
use App\Enums\RefundRequestType;
use App\Models\Order;
use App\Pictures\PicturePurpose;
use App\Rules\ProcessablePicture;
use App\Support\Refund\RefundableProducts;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Per-field rules and messages for the Returns & Refunds form, checked in
 * on-screen order so chrome.js scrolls to the first invalid field. The
 * Action re-checks everything that matters (own order, window, line ids,
 * quantities, photo) — this is only the friendly first pass.
 */
trait ValidatesReturnRequest
{
    /** @return array<int, int> order line id => qty, for the ticked lines only */
    protected function validateReturnRequest(Order $order): array
    {
        $selected = $this->selectedQuantities();
        $rules = ['include' => ['array']];
        $messages = [];

        $open = RefundableProducts::of($order);

        foreach ($order->lines as $line) {
            $left = $open[$line->id] ?? 0;

            if ($left > 0 && array_key_exists($line->id, $selected)) {
                $rules["quantities.{$line->id}"] = ['required', 'integer', 'min:1', 'max:'.$left];
                $messages["quantities.{$line->id}.required"] = 'Enter how many of this item.';
                $messages["quantities.{$line->id}.integer"] = 'Enter a whole number.';
                $messages["quantities.{$line->id}.min"] = 'Choose at least 1.';
                $messages["quantities.{$line->id}.max"] = $left === (int) $line->quantity
                    ? "You ordered {$line->quantity} of this item."
                    : "Only {$left} of this item can still be requested.";
            }
        }

        $rules += [
            'requestType' => ['required', Rule::enum(RefundRequestType::class)],
            'reason' => ['required', Rule::enum(RefundReason::class)],
            'note' => ['required', 'string', 'min:10', 'max:1000'],
            'photo' => [
                'nullable', 'file',
                'mimes:'.implode(',', RequestRefundAction::PHOTO_MIMES),
                'max:'.RequestRefundAction::PHOTO_MAX_KILOBYTES,
                new ProcessablePicture(PicturePurpose::ReturnPhoto),
            ],
        ];

        $messages += [
            'requestType.required' => 'Choose what you would like us to do.',
            'requestType.enum' => 'Choose one of the listed request types.',
            'reason.required' => 'Choose a reason for your request.',
            'reason.enum' => 'Choose one of the listed reasons.',
            'note.required' => 'Tell us what went wrong with the item.',
            'note.min' => 'Give at least 10 characters so the store understands.',
            'note.max' => 'Keep it under 1000 characters.',
            'photo.file' => 'The photo did not upload. Please try again.',
            'photo.mimes' => 'The photo must be a JPG, PNG or WEBP image.',
            'photo.max' => 'The photo must be 10 MB or smaller.',
        ];

        try {
            if ($selected === []) {
                throw ValidationException::withMessages(['include' => 'Choose at least one item to include.']);
            }

            $this->validate($rules, $messages);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());
            $this->focusFirst(array_keys($rules), $e);

            throw $e;
        }

        $picked = [];

        foreach (array_keys($selected) as $lineId) {
            // A line id that was never on this page has no quantity: the Action refuses it.
            $picked[$lineId] = (int) ($this->quantities[$lineId] ?? 0);
        }

        return $picked;
    }

    /** @return array<int, true> ticked order line ids */
    protected function selectedQuantities(): array
    {
        return array_fill_keys(array_map('intval', array_keys(array_filter($this->include))), true);
    }

    /** @param  list<string>  $fields */
    private function focusFirst(array $fields, ValidationException $e): void
    {
        foreach ($fields as $field) {
            if ($e->validator->errors()->has($field)) {
                $this->dispatch('crud-focus-invalid', field: $field);

                return;
            }
        }
    }
}
