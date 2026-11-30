<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Http\FileResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Enums\PaymentStatus;
use App\Exceptions\RecordNotFoundException;
use App\Models\MembershipPeriodModel;
use App\Models\PaymentModel;
use App\Models\PaymentProofModel;
use App\Services\Payment\PaymentExpiryService;
use App\Services\Payment\PaymentProofService;
use App\Services\Payment\PaymentVerificationService;
use App\Validators\Admin\ReasonValidator;

final class PaymentController extends Controller
{
    private const PER_PAGE = 20;

    public function __construct(
        private readonly PaymentModel $payments,
        private readonly PaymentProofModel $proofs,
        private readonly MembershipPeriodModel $periods,
        private readonly PaymentVerificationService $verification,
        private readonly PaymentProofService $proofService,
        private readonly PaymentExpiryService $expiry,
    ) {
    }

    public function index(Request $request): Response
    {
        $this->expiry->expireAll();

        $requestedStatus = $request->query('status', PaymentStatus::Pending->value);
        $status = in_array($requestedStatus, PaymentStatus::values(), true) ? (string) $requestedStatus : null;
        $search = is_string($request->query('q')) ? trim((string) $request->query('q')) : '';
        $page = max(1, (int) filter_var($request->query('page', 1), FILTER_VALIDATE_INT, ['options' => ['default' => 1]]));

        return $this->view('admin/payments/index', [
            'title' => __('payments.admin.title'),
            'breadcrumbs' => $this->breadcrumbs(),
            'filters' => ['status' => $status ?? '', 'q' => $search],
            'pendingCount' => $this->payments->countByStatus(PaymentStatus::Pending->value),
            'paginator' => $this->payments->paginate($this->payments->adminListQuery($status, mb_substr($search, 0, 100)), $page, self::PER_PAGE),
        ]);
    }

    public function show(string $id): Response
    {
        $payment = $this->findPayment((int) $id);
        $proofs = $this->proofs->forPayment((int) $id);
        $latestProof = $proofs === [] ? null : $proofs[array_key_last($proofs)];

        return $this->view('admin/payments/show', [
            'title' => $payment['invoice_number'],
            'breadcrumbs' => $this->breadcrumbs($payment['invoice_number']),
            'payment' => $payment,
            'proofs' => $proofs,
            'latestProof' => $latestProof,
            'periods' => $this->periods->forPayment((int) $id),
            'isReviewable' => $payment['status'] === PaymentStatus::Pending->value && $latestProof !== null,
            'maxUploads' => PaymentProofService::MAX_UPLOADS,
        ]);
    }

    public function proof(string $id, string $attempt): Response
    {
        $this->findPayment((int) $id);
        $file = $this->proofService->proofFile((int) $id, (int) $attempt);

        return new FileResponse($file['path'], $file['mime'], $file['name']);
    }

    public function approve(string $id): Response
    {
        $this->verification->approve((int) $id, $this->currentUserId());
        $this->flash('success', __('payments.admin.approved'));

        return $this->redirectToRoute('admin.payments.show', ['id' => $id]);
    }

    public function reject(Request $request, ReasonValidator $validator, string $id): Response
    {
        $data = $this->validateWith($request, $validator);
        $status = $this->verification->reject((int) $id, $this->currentUserId(), $data['reason']);
        $this->flash('success', __($status === PaymentStatus::RejectedFinal ? 'payments.admin.rejected_final' : 'payments.admin.rejected'));

        return $this->redirectToRoute('admin.payments.show', ['id' => $id]);
    }

    private function findPayment(int $id): array
    {
        return $this->payments->findForAdmin($id) ?? throw new RecordNotFoundException();
    }

    private function breadcrumbs(?string $current = null): array
    {
        $items = [
            ['label' => __('ui.admin_nav.admin_panel'), 'href' => route('admin.dashboard')],
            ['label' => __('payments.admin.title'), 'href' => $current !== null ? route('admin.payments.index') : null],
        ];

        if ($current !== null) {
            $items[] = ['label' => $current];
        }

        return $items;
    }
}
