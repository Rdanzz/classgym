<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Services\Content\GymSettingService;
use App\Validators\Admin\GymSettingValidator;

final class GymSettingController extends Controller
{
    public function __construct(private readonly GymSettingService $settings)
    {
    }

    public function edit(): Response
    {
        return $this->view('admin/settings/edit', [
            'title' => __('admin.settings.title'),
            'breadcrumbs' => [
                ['label' => __('ui.admin_nav.admin_panel'), 'href' => route('admin.dashboard')],
                ['label' => __('admin.settings.title')],
            ],
            'settings' => $this->settings->all(),
            'branch' => $this->settings->primaryBranch(),
        ]);
    }

    public function update(Request $request, GymSettingValidator $validator): Response
    {
        $data = $this->validateWith($request, $validator);
        $fields = [];

        foreach (array_keys(GymSettingService::FIELD_RULES) as $key) {
            $fields[$key] = $data[GymSettingService::fieldName($key)] ?? null;
        }

        $branch = array_intersect_key($data, GymSettingService::BRANCH_RULES);

        $this->settings->update($fields, $branch, $request->file('logo'), (bool) ($data['remove_logo'] ?? false), $this->currentUserId());
        $this->flash('success', __('admin.settings.updated'));

        return $this->redirectToRoute('admin.settings.edit');
    }
}
