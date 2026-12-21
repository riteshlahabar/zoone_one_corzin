<?php

declare(strict_types=1);

namespace App\Banking\Contracts;

use App\Banking\IfscLookup;

/** Finds the bank and branch behind an IFSC. */
interface IfscDirectory
{
    /**
     * Never throws for a directory that is down, slow or odd: that is an
     * Unavailable answer, and must not stop anyone from saving.
     *
     * @param  string  $ifsc  cleaned by IfscCode
     * @param  string  $requester  who is asking, for the rate limit only; it is never sent anywhere
     */
    public function find(string $ifsc, string $requester): IfscLookup;
}
