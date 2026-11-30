<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Services\MasterData\MasterDataService;

abstract class MasterDataController extends Controller
{
    abstract protected function service(): MasterDataService;

    abstract protected function routePrefix(): string;

    abstract protected function langPrefix(): string;

    public function toggle(string $id): Response
    {
        $activated = $this->service()->toggle((int) $id);

        $this->flash('success', __($activated ? 'admin.common.activated' : 'admin.common.deactivated'));

        return $this->redirectToRoute($this->routePrefix() . '.index');
    }

    public function destroy(string $id): Response
    {
        $this->service()->delete((int) $id);
        $this->flash('success', __('admin.common.deleted'));

        return $this->redirectToRoute($this->routePrefix() . '.index');
    }

    protected function filters(Request $request): array
    {
        $search = $request->query('q');
        $status = $request->query('status');

        return [
            'q' => is_string($search) ? mb_substr(trim($search), 0, 100) : '',
            'status' => in_array($status, ['active', 'inactive'], true) ? $status : '',
            'page' => max(1, (int) filter_var($request->query('page', 1), FILTER_VALIDATE_INT, ['options' => ['default' => 1]])),
        ];
    }

    protected function activeFilter(array $filters): ?bool
    {
        return match ($filters['status']) {
            'active' => true,
            'inactive' => false,
            default => null,
        };
    }

    protected function breadcrumbs(?string $current = null): array
    {
        $items = [
            ['label' => __('ui.admin_nav.admin_panel'), 'href' => route('admin.dashboard')],
            ['label' => __($this->langPrefix() . '.title'), 'href' => $current !== null ? route($this->routePrefix() . '.index') : null],
        ];

        if ($current !== null) {
            $items[] = ['label' => $current];
        }

        return $items;
    }
}
