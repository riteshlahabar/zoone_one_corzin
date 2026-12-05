<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use Livewire\Features\SupportTesting\Testable;

/**
 * Reading back what a CRUD kit export actually wrote.
 *
 * Livewire hands a streamed download to a test as a base64 effect rather than
 * a response, so every export assertion needs this one decode. It was copied
 * into three test files before it was pulled out here.
 */
trait ReadsAnExport
{
    private function csvFrom(Testable $screen): string
    {
        $download = $screen->effects['download'] ?? null;

        $this->assertNotNull($download, 'The export produced no download.');

        return base64_decode((string) $download['content'], true) ?: '';
    }
}
