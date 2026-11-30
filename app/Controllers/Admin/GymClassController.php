<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Enums\Difficulty;
use App\Models\ClassCategoryModel;
use App\Models\GymClassModel;
use App\Models\InstructorModel;
use App\Services\MasterData\GymClassService;
use App\Services\MasterData\MasterDataService;
use App\Validators\Admin\GymClassValidator;

final class GymClassController extends MasterDataController
{
    public function __construct(
        private readonly GymClassService $classes,
        private readonly GymClassModel $model,
        private readonly ClassCategoryModel $categories,
        private readonly InstructorModel $instructors,
    ) {
    }

    public function index(Request $request): Response
    {
        $filters = $this->filters($request);
        $categoryId = filter_var($request->query('category'), FILTER_VALIDATE_INT) ?: null;
        $filters['category'] = $categoryId;

        return $this->view('admin/classes/index', [
            'title' => __('admin.classes.title'),
            'breadcrumbs' => $this->breadcrumbs(),
            'filters' => $filters,
            'categoryOptions' => $this->categories->options(),
            'paginator' => $this->model->paginate(
                $this->model->listQuery($filters['q'], $this->activeFilter($filters), $categoryId),
                $filters['page'],
            ),
        ]);
    }

    public function create(): Response
    {
        return $this->form(null);
    }

    public function store(Request $request, GymClassValidator $validator): Response
    {
        $data = $this->validateWith($request, $validator);
        $this->classes->create($data, $request->file('image'));
        $this->flash('success', __('admin.common.created'));

        return $this->redirectToRoute('admin.classes.index');
    }

    public function edit(string $id): Response
    {
        return $this->form($this->classes->find((int) $id));
    }

    public function update(Request $request, GymClassValidator $validator, string $id): Response
    {
        $data = $this->validateWith($request, $validator);
        $this->classes->update((int) $id, $data, $request->file('image'), (bool) ($data['remove_image'] ?? false));
        $this->flash('success', __('admin.common.updated'));

        return $this->redirectToRoute('admin.classes.index');
    }

    protected function service(): MasterDataService
    {
        return $this->classes;
    }

    protected function routePrefix(): string
    {
        return 'admin.classes';
    }

    protected function langPrefix(): string
    {
        return 'admin.classes';
    }

    private function form(?array $class): Response
    {
        $heading = __($class === null ? 'admin.classes.create' : 'admin.classes.edit');
        $difficulties = [];

        foreach (Difficulty::cases() as $difficulty) {
            $difficulties[$difficulty->value] = $difficulty->label();
        }

        return $this->view('admin/classes/form', [
            'title' => $heading,
            'heading' => $heading,
            'breadcrumbs' => $this->breadcrumbs($heading),
            'class' => $class,
            'categoryOptions' => $this->categories->options($class !== null ? (int) $class['category_id'] : null),
            'instructorOptions' => $this->instructors->options($class !== null && $class['default_instructor_id'] !== null ? (int) $class['default_instructor_id'] : null),
            'difficulties' => $difficulties,
        ]);
    }
}
