<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Models\ClassCategoryModel;
use App\Services\MasterData\CategoryService;
use App\Services\MasterData\MasterDataService;
use App\Validators\Admin\CategoryValidator;

final class ClassCategoryController extends MasterDataController
{
    public function __construct(
        private readonly CategoryService $categories,
        private readonly ClassCategoryModel $model,
    ) {
    }

    public function index(Request $request): Response
    {
        $filters = $this->filters($request);

        return $this->view('admin/categories/index', [
            'title' => __('admin.categories.title'),
            'breadcrumbs' => $this->breadcrumbs(),
            'filters' => $filters,
            'paginator' => $this->model->paginate($this->model->listQuery($filters['q'], $this->activeFilter($filters)), $filters['page']),
        ]);
    }

    public function create(): Response
    {
        return $this->form(null);
    }

    public function store(Request $request): Response
    {
        $data = $this->validateWith($request, new CategoryValidator());
        $this->categories->create($data, $request->file('image'));
        $this->flash('success', __('admin.common.created'));

        return $this->redirectToRoute('admin.categories.index');
    }

    public function edit(string $id): Response
    {
        return $this->form($this->categories->find((int) $id));
    }

    public function update(Request $request, string $id): Response
    {
        $data = $this->validateWith($request, new CategoryValidator((int) $id));
        $this->categories->update((int) $id, $data, $request->file('image'), (bool) ($data['remove_image'] ?? false));
        $this->flash('success', __('admin.common.updated'));

        return $this->redirectToRoute('admin.categories.index');
    }

    protected function service(): MasterDataService
    {
        return $this->categories;
    }

    protected function routePrefix(): string
    {
        return 'admin.categories';
    }

    protected function langPrefix(): string
    {
        return 'admin.categories';
    }

    private function form(?array $category): Response
    {
        $heading = __($category === null ? 'admin.categories.create' : 'admin.categories.edit');

        return $this->view('admin/categories/form', [
            'title' => $heading,
            'heading' => $heading,
            'breadcrumbs' => $this->breadcrumbs($heading),
            'category' => $category,
        ]);
    }
}
