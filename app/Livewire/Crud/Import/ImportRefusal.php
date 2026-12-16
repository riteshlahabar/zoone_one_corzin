<?php

declare(strict_types=1);

namespace App\Livewire\Crud\Import;

use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * What an import may tell the user about the exception that stopped it. Our
 * own refusals ("A food item has no SKU.") are written for people and pass
 * through. Anything else, such as a database error, becomes a general message;
 * the real one is only report()ed.
 */
final class ImportRefusal
{
    public const UNEXPECTED = 'Something went wrong on our side. Please try again later.';

    public static function message(Throwable $e): string
    {
        return self::isOurs($e) ? $e->getMessage() : self::UNEXPECTED;
    }

    /** Names the file's line. +2: the header is line 1, and spreadsheet users count from 1. */
    public static function atRow(int $index, Throwable $e): RuntimeException
    {
        return new RuntimeException('Row '.($index + 2).' — '.self::message($e), 0, $e);
    }

    /**
     * The Actions refuse with App\Exceptions or with these two classes
     * themselves. Never by instanceof: a QueryException is a RuntimeException
     * too. A library throws the same two classes, so where it came from counts.
     */
    public static function isOurs(Throwable $e): bool
    {
        return str_starts_with($e::class, 'App\\Exceptions\\')
            || (in_array($e::class, [RuntimeException::class, InvalidArgumentException::class], true)
                && ! str_starts_with($e->getFile(), base_path('vendor')));
    }
}
