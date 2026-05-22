<?php
function pagination_params(int $defaultPerPage): array
{
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    if ($page < 1) {
        $page = 1;
    }
    $perPage = isset($_GET['per_page']) ? (int)$_GET['per_page'] : $defaultPerPage;
    if ($perPage < 1 || $perPage > 100) {
        $perPage = $defaultPerPage;
    }
    $offset = ($page - 1) * $perPage;
    return [$page, $perPage, $offset];
}
