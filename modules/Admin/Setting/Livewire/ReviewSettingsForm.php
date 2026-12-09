<?php

declare(strict_types=1);

namespace Modules\Admin\Setting\Livewire;

use App\Actions\Review\SaveReviewSettingsAction;
use App\Repositories\Contracts\ReviewSettingRepositoryContract;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Admin\Setting\Livewire\Concerns\FocusesFirstInvalidField;

/**
 * How the home page picks its "Top-rated local stores". The 4★ auto-publish
 * line for new reviews is a fixed rule (ReviewStatus::AUTO_PUBLISH_FROM),
 * not a setting.
 */
#[Layout('cuba.layouts.master')]
final class ReviewSettingsForm extends Component
{
    use FocusesFirstInvalidField;

    public string $minAverage = '4.0';

    public string $minReviews = '3';

    public string $storeLimit = '4';

    public function mount(ReviewSettingRepositoryContract $settings): void
    {
        $row = $settings->current();
        $this->minAverage = number_format($row->homeMinAverage(), 1);
        $this->minReviews = (string) $row->home_min_reviews;
        $this->storeLimit = (string) $row->home_store_limit;
    }

    public function save(SaveReviewSettingsAction $save): void
    {
        $this->validateAndFocus(
            [
                'minAverage' => ['required', 'numeric', 'between:1,5', 'regex:/^\d(\.\d)?$/'],
                'minReviews' => ['required', 'integer', 'between:1,1000'],
                'storeLimit' => ['required', 'integer', 'between:1,24'],
            ],
            [
                'minAverage.required' => 'Enter the lowest average rating a store needs.',
                'minAverage.numeric' => 'The average must be a number such as 4.0.',
                'minAverage.between' => 'The average must be between 1.0 and 5.0.',
                'minAverage.regex' => 'Use one decimal place at most, such as 4.5.',
                'minReviews.required' => 'Enter how many reviews a store needs.',
                'minReviews.integer' => 'The review count must be a whole number.',
                'minReviews.between' => 'The review count must be between 1 and 1000.',
                'storeLimit.required' => 'Enter how many stores the home page shows.',
                'storeLimit.integer' => 'The number of stores must be a whole number.',
                'storeLimit.between' => 'Show between 1 and 24 stores.',
            ],
            ['minAverage', 'minReviews', 'storeLimit'],
        );

        $save->handle((float) $this->minAverage, (int) $this->minReviews, (int) $this->storeLimit);

        session()->now('success', 'Review settings saved. The home page uses them straight away.');
    }

    public function render(): View
    {
        return view('admin::setting.reviews')->layoutData([
            'pageTitle' => 'Review settings',
            'breadcrumbs' => [
                ['label' => 'System settings', 'route' => 'admin.setting.index'],
                ['label' => 'Review settings'],
            ],
        ]);
    }
}
