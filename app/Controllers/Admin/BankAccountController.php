<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Models\BankAccountModel;
use App\Services\MasterData\BankAccountService;
use App\Services\MasterData\MasterDataService;
use App\Validators\Admin\BankAccountValidator;

final class BankAccountController extends MasterDataController
{
    public function __construct(
        private readonly BankAccountService $accounts,
        private readonly BankAccountModel $model,
    ) {
    }

    public function index(Request $request): Response
    {
        $filters = $this->filters($request);

        return $this->view('admin/bank-accounts/index', [
            'title' => __('admin.bank_accounts.title'),
            'breadcrumbs' => $this->breadcrumbs(),
            'filters' => $filters,
            'paginator' => $this->model->paginate($this->model->listQuery($this->activeFilter($filters)), $filters['page']),
        ]);
    }

    public function create(): Response
    {
        return $this->form(null);
    }

    public function store(Request $request, BankAccountValidator $validator): Response
    {
        $this->accounts->create($this->validateWith($request, $validator));
        $this->flash('success', __('admin.common.created'));

        return $this->redirectToRoute('admin.bank-accounts.index');
    }

    public function edit(string $id): Response
    {
        return $this->form($this->accounts->find((int) $id));
    }

    public function update(Request $request, BankAccountValidator $validator, string $id): Response
    {
        $this->accounts->update((int) $id, $this->validateWith($request, $validator));
        $this->flash('success', __('admin.common.updated'));

        return $this->redirectToRoute('admin.bank-accounts.index');
    }

    protected function service(): MasterDataService
    {
        return $this->accounts;
    }

    protected function routePrefix(): string
    {
        return 'admin.bank-accounts';
    }

    protected function langPrefix(): string
    {
        return 'admin.bank_accounts';
    }

    private function form(?array $account): Response
    {
        $heading = __($account === null ? 'admin.bank_accounts.create' : 'admin.bank_accounts.edit');

        return $this->view('admin/bank-accounts/form', [
            'title' => $heading,
            'heading' => $heading,
            'breadcrumbs' => $this->breadcrumbs($heading),
            'account' => $account,
        ]);
    }
}
