<?php

declare(strict_types=1);

namespace App\Pictures;

/**
 * How much memory a picture may use. Shared hosting often starts PHP at
 * 128 MB; where the host allows it, the limit is raised to 256 MB for the
 * length of one picture and then put back.
 */
class MemoryBudget
{
    private const RAISED = 256 * 1024 * 1024;

    /** @template T @param callable(): T $work @return T */
    public function raisedFor(callable $work): mixed
    {
        $before = (string) ini_get('memory_limit');
        $limit = $this->limit();
        $raised = $limit !== null && $limit < self::RAISED
            && function_exists('ini_set') && @ini_set('memory_limit', (string) self::RAISED) !== false;

        try {
            return $work();
        } finally {
            if ($raised) {
                @ini_set('memory_limit', $before);
            }
        }
    }

    /** Bytes still free under the limit in force; null when there is no limit. */
    public function available(): ?int
    {
        $limit = $this->limit();

        return $limit === null ? null : max(0, $limit - memory_get_usage(true));
    }

    private function limit(): ?int
    {
        $bytes = ini_parse_quantity((string) ini_get('memory_limit'));

        return $bytes < 1 ? null : $bytes;
    }
}
