<?php

declare(strict_types=1);

namespace Tests\Smoke;

use Tests\TestCase;

/**
 * Rules the migration files must obey that the test suite cannot otherwise
 * catch: `phpunit.xml` runs on SQLite, so MySQL-only schema traps reach
 * production untested. These assertions read the files instead.
 *
 *   php artisan test --filter=MigrationSchemaSmokeTest
 */
final class MigrationSchemaSmokeTest extends TestCase
{
    /**
     * MySQL gives a bare `TIMESTAMP NOT NULL` an implicit default when
     * `explicit_defaults_for_timestamp` is off, which it is on most shared
     * hosts. The first such column in a table silently becomes
     * `DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` — rewriting the
     * value on every save — and a second one fails the migration outright
     * with error 1067. `dateTime()` takes no implicit default.
     *
     * It cost a failed deploy on 08-12-2026 (`bookings.ends_at`).
     */
    public function test_no_migration_declares_a_bare_non_nullable_timestamp(): void
    {
        $offenders = [];

        foreach (glob(database_path('migrations/*.php')) ?: [] as $file) {
            foreach (file($file) ?: [] as $number => $line) {
                if (preg_match("/->timestamp\('([a-z_]+)'\);/", $line, $match) === 1) {
                    $offenders[] = basename($file).':'.($number + 1).' — '.$match[1];
                }
            }
        }

        $this->assertSame([], $offenders, implode("\n", [
            'A bare timestamp() column is NOT NULL with no default, which MySQL',
            'then defaults for you. Use dateTime(), or ->nullable(), or',
            '->useCurrent() when the default is what you want:',
            ...$offenders,
        ]));
    }
}
