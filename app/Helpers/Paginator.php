<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Bounds-safe pagination calculator for database queries and view controls.
 */
final class Paginator
{
    private int $totalItems;
    private int $perPage;
    private int $currentPage;
    private int $totalPages;

    public function __construct(int $totalItems, int $perPage = 15, int $currentPage = 1, int $maxPerPage = 100)
    {
        $this->totalItems = max(0, $totalItems);
        $this->perPage = max(1, min($perPage, $maxPerPage));
        $this->totalPages = max(1, (int) ceil($this->totalItems / $this->perPage));
        $this->currentPage = max(1, min($currentPage, $this->totalPages));
    }

    public function totalItems(): int
    {
        return $this->totalItems;
    }

    public function perPage(): int
    {
        return $this->perPage;
    }

    public function currentPage(): int
    {
        return $this->currentPage;
    }

    public function totalPages(): int
    {
        return $this->totalPages;
    }

    public function offset(): int
    {
        return ($this->currentPage - 1) * $this->perPage;
    }

    public function hasPrevious(): bool
    {
        return $this->currentPage > 1;
    }

    public function hasNext(): bool
    {
        return $this->currentPage < $this->totalPages;
    }

    public function previousPage(): int
    {
        return max(1, $this->currentPage - 1);
    }

    public function nextPage(): int
    {
        return min($this->totalPages, $this->currentPage + 1);
    }

    /**
     * @return array<int, int>
     */
    public function pages(int $window = 2): array
    {
        $start = max(1, $this->currentPage - $window);
        $end = min($this->totalPages, $this->currentPage + $window);
        return range($start, $end);
    }

    /**
     * @return array<string, int|bool|array<int, int>>
     */
    public function toArray(): array
    {
        return [
            'total_items' => $this->totalItems,
            'per_page' => $this->perPage,
            'current_page' => $this->currentPage,
            'total_pages' => $this->totalPages,
            'offset' => $this->offset(),
            'has_previous' => $this->hasPrevious(),
            'has_next' => $this->hasNext(),
            'pages' => $this->pages(),
        ];
    }
}
