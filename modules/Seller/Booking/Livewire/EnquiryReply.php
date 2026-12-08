<?php

declare(strict_types=1);

namespace Modules\Seller\Booking\Livewire;

use App\Actions\Booking\ReplyToEnquiryAction;
use App\Models\Enquiry;
use App\Repositories\Contracts\EnquiryRepositoryContract;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Seller\Shell\CurrentStore;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** One enquiry and the reply box. Scoped to the signed-in store. */
#[Layout('cuba.layouts.master')]
final class EnquiryReply extends Component
{
    public int $enquiryId;

    public string $reply = '';

    public function mount(int $id): void
    {
        $this->enquiryId = $id;
        $this->reply = (string) $this->enquiry()->reply;
    }

    public function send(ReplyToEnquiryAction $action): void
    {
        $this->validate(
            ['reply' => ['required', 'string', 'max:1000']],
            ['reply.required' => 'Write your reply.', 'reply.max' => 'Keep the reply under 1000 characters.'],
        );
        $action->handle($this->enquiry(), $this->reply);
        session()->now('success', 'Reply sent. The customer sees it in their account.');
    }

    public function render(): View
    {
        return view('seller-booking::enquiry', ['enquiry' => $this->enquiry()])->layoutData([
            'pageTitle' => 'Enquiry',
            'breadcrumbs' => [['label' => 'Enquiries', 'route' => 'seller.enquiry.index'], ['label' => 'Reply']],
        ]);
    }

    private function enquiry(): Enquiry
    {
        return app(EnquiryRepositoryContract::class)->findForSeller($this->enquiryId, (int) app(CurrentStore::class)->orFail()->id)
            ?? throw new NotFoundHttpException;
    }
}
