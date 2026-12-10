<?php

/** @return array{offset: int, pages: int, page: int, per_page: int} */
function paginate(int $total, int $page, int $perPage = 12): array
{
    $perPage = max(1, $perPage);
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, $page), $pages);
    return ['offset' => ($page - 1) * $perPage, 'pages' => $pages, 'page' => $page, 'per_page' => $perPage];
}
