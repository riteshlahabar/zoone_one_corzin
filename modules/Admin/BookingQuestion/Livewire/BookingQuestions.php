<?php

declare(strict_types=1);

namespace Modules\Admin\BookingQuestion\Livewire;

use App\Actions\Booking\SaveBookingQuestionAction;
use App\Exceptions\BookingBlockedException;
use App\Models\BookingQuestion;
use App\Repositories\Contracts\ServiceRepositoryContract;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The questions a service category asks at booking ("Home size", "Cleaning
 * type"). Catalog setup only: admin never touches a booking itself.
 */
#[Layout('cuba.layouts.master')]
final class BookingQuestions extends Component
{
    #[Url(as: 'category')]
    public int $categoryId = 0;

    public ?int $editingId = null;

    public string $label = '';

    public string $options = '';

    public bool $required = true;

    public int $position = 0;

    public function mount(ServiceRepositoryContract $services): void
    {
        $categories = $services->serviceCategories();
        $this->categoryId = $categories->contains('id', $this->categoryId) ? $this->categoryId : (int) ($categories->first()?->id ?? 0);
    }

    public function updatedCategoryId(): void
    {
        $this->resetForm();
    }

    public function edit(int $id): void
    {
        $question = $this->find($id);
        $this->editingId = (int) $question->id;
        $this->label = $question->label;
        $this->options = implode("\n", $question->optionList());
        $this->required = (bool) $question->is_required;
        $this->position = (int) $question->position;
    }

    public function delete(int $id): void
    {
        $this->find($id)->delete();
        $this->resetForm();
        session()->now('success', 'Question removed. Bookings already placed keep their answers.');
    }

    public function resetForm(): void
    {
        $this->reset('editingId', 'label', 'options', 'required', 'position');
        $this->resetValidation();
    }

    public function save(SaveBookingQuestionAction $save): void
    {
        $this->resetValidation();

        try {
            $save->handle(
                $this->categoryId,
                $this->label,
                preg_split('/\r\n|\r|\n|,/', $this->options) ?: [],
                $this->required,
                $this->position,
                $this->editingId === null ? null : $this->find($this->editingId),
            );
        } catch (BookingBlockedException $e) {
            $this->addError($e->field, $e->getMessage());

            return;
        }

        $this->resetForm();
        session()->now('success', 'Question saved.');
    }

    public function render(ServiceRepositoryContract $services): View
    {
        return view('admin::booking-questions', [
            'categories' => $services->serviceCategories(),
            'questions' => $this->categoryId === 0 ? collect() : $services->questionsForCategory($this->categoryId),
        ])->layoutData([
            'pageTitle' => 'Booking questions',
            'breadcrumbs' => [['label' => 'Catalog'], ['label' => 'Booking questions']],
        ]);
    }

    private function find(int $id): BookingQuestion
    {
        return BookingQuestion::query()->where('category_id', $this->categoryId)->findOrFail($id);
    }
}
