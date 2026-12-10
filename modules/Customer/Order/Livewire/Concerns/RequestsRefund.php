<?php

declare(strict_types=1);

namespace Modules\Customer\Order\Livewire\Concerns;

use App\Actions\Refund\RequestRefundAction;
use App\Enums\RefundReason;
use App\Exceptions\RefundBlockedException;
use App\Models\Order;
use App\Support\RefundWindow;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * "Request a refund / return" on a delivered order, inside the refund window.
 * The screen validates; RequestRefundAction owns every rule (own order,
 * delivered, window open, one request per order, photo re-checked). Needs
 * Livewire's WithFileUploads on the component.
 */
trait RequestsRefund
{
    public bool $requestingRefund = false;

    public string $refundReason = '';

    public string $refundNote = '';

    /** @var TemporaryUploadedFile|null */
    public $refundPhoto = null;

    public function askForRefund(): void
    {
        $this->requestingRefund = $this->canRequestRefund($this->orderOrFail());
        $this->resetRefundForm();
    }

    public function dismissRefund(): void
    {
        $this->requestingRefund = false;
        $this->resetRefundForm();
    }

    public function submitRefund(): void
    {
        $order = $this->orderOrFail();
        $this->validateRefund();

        try {
            app(RequestRefundAction::class)->handle(
                $order,
                Auth::user(),
                RefundReason::from($this->refundReason),
                $this->refundNote,
                $this->refundPhoto,
            );
            session()->flash('success', 'Your refund request is in. We will let you know the decision.');
        } catch (RefundBlockedException $e) {
            session()->flash('error', $e->getMessage());
        }

        $this->dismissRefund();
    }

    protected function canRequestRefund(Order $order): bool
    {
        return $order->refundRequest === null && app(RefundWindow::class)->isOpen($order);
    }

    private function resetRefundForm(): void
    {
        $this->refundReason = '';
        $this->refundNote = '';
        $this->refundPhoto = null;
        $this->resetValidation();
    }

    private function validateRefund(): void
    {
        $order = ['refundReason', 'refundNote', 'refundPhoto'];

        try {
            $this->validate([
                'refundReason' => ['required', Rule::enum(RefundReason::class)],
                'refundNote' => ['required', 'string', 'min:10', 'max:1000'],
                'refundPhoto' => [
                    'nullable', 'file',
                    'mimes:'.implode(',', RequestRefundAction::PHOTO_MIMES),
                    'max:'.RequestRefundAction::PHOTO_MAX_KILOBYTES,
                ],
            ], [
                'refundReason.required' => 'Choose why you want a refund.',
                'refundReason.enum' => 'Choose one of the listed reasons.',
                'refundNote.required' => 'Tell us what went wrong with this order.',
                'refundNote.min' => 'Give at least 10 characters so the store understands.',
                'refundNote.max' => 'Keep the note under 1000 characters.',
                'refundPhoto.file' => 'The photo did not upload. Please try again.',
                'refundPhoto.mimes' => 'The photo must be a JPG, PNG or WEBP image.',
                'refundPhoto.max' => 'The photo must be 4 MB or smaller.',
            ]);
        } catch (ValidationException $e) {
            foreach ($order as $field) {
                if ($e->validator->errors()->has($field)) {
                    $this->dispatch('crud-focus-invalid', field: $field);
                    break;
                }
            }

            throw $e;
        }
    }
}
