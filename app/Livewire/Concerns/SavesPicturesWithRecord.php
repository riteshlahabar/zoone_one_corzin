<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Exceptions\PictureRefusedException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * For a ResourceForm that saves a record first and its pictures after it:
 * all or nothing. A picture refused at the last step leaves no half-saved
 * record behind, so saving again does not create it twice.
 */
trait SavesPicturesWithRecord
{
    protected function saveRecord(): ?string
    {
        try {
            return DB::transaction(fn (): ?string => $this->persist());
        } catch (PictureRefusedException|ValidationException $e) {
            // Set before the picture was refused; nothing was saved.
            session()->forget('success');

            throw $e;
        }
    }
}
