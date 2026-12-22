<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use Livewire\Attributes\Locked;

/**
 * Where Create or Save goes: back to the form's own list. When the seller
 * opened the form from that list, the list comes back as they left it —
 * search, filters, sort and page — read from the Referer as the form loads.
 *
 * The open-redirect guard: only this site's own address of that one list
 * route is kept, rebuilt from route() so the host is never the input's.
 * Another site, page or route, or anything odd, means the plain list.
 */
trait ReturnsToList
{
    private const MAX_LIST_ADDRESS_LENGTH = 2000;

    /** The list address the form was opened from; null for the plain list. */
    #[Locked]
    public ?string $listAddress = null;

    /** The list this form belongs to, such as seller.item.index. */
    abstract protected function listRoute(): string;

    public function mountReturnsToList(): void
    {
        $this->listAddress = $this->ownListAddress(request()->headers->get('referer'));
    }

    /** Checked again on the way out, whatever the snapshot carried. */
    private function backToList(): string
    {
        return $this->ownListAddress($this->listAddress) ?? route($this->listRoute());
    }

    private function ownListAddress(?string $url): ?string
    {
        // Spaces, control characters and backslashes are read differently by
        // browsers and by parse_url(), so none is accepted.
        if ($url === null || strlen($url) > self::MAX_LIST_ADDRESS_LENGTH || preg_match('/[\x00-\x20\x7F\\\\]/', $url) === 1) {
            return null;
        }

        $list = route($this->listRoute());
        $parts = parse_url($url);
        $own = parse_url($list);

        if ($parts === false || $own === false || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        $origin = $this->listOrigin($parts);

        if ($origin === null || $origin !== $this->listOrigin($own) || ($parts['path'] ?? '') !== ($own['path'] ?? '/')) {
            return null;
        }

        $query = (string) ($parts['query'] ?? '');

        return $query === '' ? $list : $list.'?'.$query;
    }

    /** @param array<string, int|string> $parts */
    private function listOrigin(array $parts): ?string
    {
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return null;
        }

        return $scheme.'://'.$host.':'.($parts['port'] ?? ($scheme === 'https' ? 443 : 80));
    }
}
