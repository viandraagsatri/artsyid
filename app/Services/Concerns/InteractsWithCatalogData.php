<?php

namespace App\Services\Concerns;

use Illuminate\Pagination\LengthAwarePaginator;

trait InteractsWithCatalogData
{
    public static function resolveSafeImageUrl(?string $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }

        $trimmed = trim($url);
        if ($trimmed === '' || preg_match('/[\x00-\x1F\x7F]/', $trimmed) === 1) {
            return null;
        }

        if (
            str_starts_with($trimmed, '/storage/')
            || str_starts_with($trimmed, 'https://')
            || str_starts_with($trimmed, 'http://')
        ) {
            return $trimmed;
        }

        return null;
    }

    protected function buildPaginationItems(LengthAwarePaginator $paginator): array
    {
        $lastPage = max(1, $paginator->lastPage());
        $currentPage = $paginator->currentPage();

        $numbers = [1, $lastPage];
        for ($page = max(1, $currentPage - 2); $page <= min($lastPage, $currentPage + 2); $page++) {
            $numbers[] = $page;
        }
        $numbers = array_values(array_unique($numbers));
        sort($numbers);

        $pages = [];
        $previous = null;

        foreach ($numbers as $page) {
            if ($previous !== null && $page - $previous === 2) {
                $gapPage = $previous + 1;
                $pages[] = [
                    'type' => 'page',
                    'number' => $gapPage,
                    'url' => $paginator->url($gapPage),
                    'active' => $gapPage === $currentPage,
                ];
            } elseif ($previous !== null && $page - $previous > 2) {
                $pages[] = [
                    'type' => 'ellipsis',
                    'number' => null,
                    'url' => null,
                    'active' => false,
                ];
            }

            $pages[] = [
                'type' => 'page',
                'number' => $page,
                'url' => $paginator->url($page),
                'active' => $page === $currentPage,
            ];

            $previous = $page;
        }

        return $pages;
    }

    protected function normalizeTosList(mixed $items): array
    {
        if (! is_array($items)) {
            return [];
        }

        return array_values(array_filter(
            array_map(fn ($item) => is_scalar($item) ? trim((string) $item) : '', $items),
            fn (string $text) => $text !== ''
        ));
    }

    protected function scalarParam(array $params, string $key, string $default = ''): string
    {
        if (! array_key_exists($key, $params) || ! is_scalar($params[$key])) {
            return $default;
        }

        return trim((string) $params[$key]);
    }

    protected function escapeLike(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }
}
