<?php

$paginator = $paginator ?? ['page' => 1, 'last_page' => 1];
$routeName = $routeName ?? 'admin.dashboard';
$query = array_filter($filters ?? [], static fn (mixed $value, string $key): bool => $key !== 'page' && $value !== null && $value !== '', ARRAY_FILTER_USE_BOTH);
?>
<?= $this->component('pagination', [
    'page' => (int) $paginator['page'],
    'lastPage' => (int) $paginator['last_page'],
    'url' => static fn (int $page): string => route($routeName, array_merge($query, ['page' => $page])),
]) ?>
