<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Models\InstructorModel;
use App\Services\MasterData\InstructorService;
use App\Services\MasterData\MasterDataService;
use App\Validators\Admin\InstructorValidator;

final class InstructorController extends MasterDataController
{
    public function __construct(
        private readonly InstructorService $instructors,
        private readonly InstructorModel $model,
    ) {
    }

    public function index(Request $request): Response
    {
        $filters = $this->filters($request);

        return $this->view('admin/instructors/index', [
            'title' => __('admin.instructors.title'),
            'breadcrumbs' => $this->breadcrumbs(),
            'filters' => $filters,
            'paginator' => $this->model->paginate($this->model->listQuery($filters['q'], $this->activeFilter($filters)), $filters['page']),
        ]);
    }

    public function create(): Response
    {
        return $this->form(null);
    }

    public function store(Request $request, InstructorValidator $validator): Response
    {
        $data = $this->validateWith($request, $validator);
        $this->instructors->create($data, $request->file('photo'));
        $this->flash('success', __('admin.common.created'));

        return $this->redirectToRoute('admin.instructors.index');
    }

    public function edit(string $id): Response
    {
        return $this->form($this->instructors->find((int) $id));
    }

    public function update(Request $request, InstructorValidator $validator, string $id): Response
    {
        $data = $this->validateWith($request, $validator);
        $this->instructors->update((int) $id, $data, $request->file('photo'), (bool) ($data['remove_photo'] ?? false));
        $this->flash('success', __('admin.common.updated'));

        return $this->redirectToRoute('admin.instructors.index');
    }

    protected function service(): MasterDataService
    {
        return $this->instructors;
    }

    protected function routePrefix(): string
    {
        return 'admin.instructors';
    }

    protected function langPrefix(): string
    {
        return 'admin.instructors';
    }

    private function form(?array $instructor): Response
    {
        $heading = __($instructor === null ? 'admin.instructors.create' : 'admin.instructors.edit');

        return $this->view('admin/instructors/form', [
            'title' => $heading,
            'heading' => $heading,
            'breadcrumbs' => $this->breadcrumbs($heading),
            'instructor' => $instructor,
        ]);
    }
}
