<?php

declare(strict_types=1);

namespace App\Core;

final class Paginator
{
    private function __construct(
        private readonly int $page,
        private readonly int $parPage,
        private readonly int $total,
        private readonly string $chemin,
        private readonly array $query
    ) {
    }

    public static function fromRequest(int $total, int $parPage = 15): self
    {
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $query = $_GET;
        unset($query['page']);

        $chemin = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

        return new self(
            $page,
            $parPage,
            max(0, $total),
            is_string($chemin) && $chemin !== '' ? $chemin : '/',
            $query
        );
    }

    public function page(): int
    {
        return $this->page;
    }

    public function parPage(): int
    {
        return $this->parPage;
    }

    public function total(): int
    {
        return $this->total;
    }

    public function dernierPage(): int
    {
        return max(1, (int) ceil($this->total / $this->parPage));
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->parPage;
    }

    public function aPrecedent(): bool
    {
        return $this->page > 1;
    }

    public function aSuivant(): bool
    {
        return $this->page < $this->dernierPage();
    }

    public function url(int $page): string
    {
        $query = $this->query;

        if ($page > 1) {
            $query['page'] = $page;
        } else {
            unset($query['page']);
        }

        return $this->chemin . ($query !== [] ? '?' . http_build_query($query) : '');
    }

    /** @return array<int, int> */
    public function pages(int $rayon = 2): array
    {
        $debut = max(1, $this->page - $rayon);
        $fin = min($this->dernierPage(), $this->page + $rayon);

        return range($debut, $fin);
    }

    public function de(): int
    {
        return $this->total === 0 ? 0 : $this->offset() + 1;
    }

    public function a(): int
    {
        return min($this->offset() + $this->parPage, $this->total);
    }
}