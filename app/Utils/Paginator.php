<?php

declare(strict_types=1);

namespace App\Utils;

/**
 * Small pagination value object shared by backoffice listings.
 *
 * It clamps the requested page to the available range so an out-of-range or
 * crafted "?page=" never produces an empty page or a negative offset.
 */
final class Paginator
{
    private int $page;

    private int $perPage;

    private int $total;

    private int $lastPage;

    public function __construct(int $total, int $page = 1, int $perPage = 10)
    {
        $this->perPage = max(1, $perPage);
        $this->total = max(0, $total);
        $this->lastPage = max(1, (int) ceil($this->total / $this->perPage));
        $this->page = min(max(1, $page), $this->lastPage);
    }

    public function page(): int
    {
        return $this->page;
    }

    public function perPage(): int
    {
        return $this->perPage;
    }

    public function total(): int
    {
        return $this->total;
    }

    public function lastPage(): int
    {
        return $this->lastPage;
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }

    public function from(): int
    {
        return $this->total === 0 ? 0 : $this->offset() + 1;
    }

    public function to(): int
    {
        return min($this->offset() + $this->perPage, $this->total);
    }

    public function hasPrevious(): bool
    {
        return $this->page > 1;
    }

    public function hasNext(): bool
    {
        return $this->page < $this->lastPage;
    }

    public function previousPage(): int
    {
        return max(1, $this->page - 1);
    }

    public function nextPage(): int
    {
        return min($this->lastPage, $this->page + 1);
    }

    /**
     * Page numbers to display around the current page.
     *
     * @return array<int, int>
     */
    public function pages(int $radius = 2): array
    {
        $start = max(1, $this->page - $radius);
        $end = min($this->lastPage, $this->page + $radius);

        return range($start, $end);
    }
}
