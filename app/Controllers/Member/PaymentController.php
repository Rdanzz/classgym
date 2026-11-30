<?php

declare(strict_types=1);

namespace App\Controllers\Member;

use App\Controllers\Controller;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Exceptions\RecordNotFoundException;
use App\Models\MembershipPeriodModel;
use App\Models\PaymentModel;
use App\Models\PaymentProofModel;
use App\Services\Payment\PaymentExpiryService;
use App\Services\Payment\PaymentProofService;

final class PaymentController extends Controller
{
    private const PER_PAGE = 10;

    public function __construct(
        private readonly PaymentModel $payments,
        private readonly PaymentProofModel $proofs,
        private readonly MembershipPeriodModel $periods,
        private readonly PaymentProofService $proofService,
        private readonly PaymentExpiryService $expiry,
    ) {
    }

    public function index(Request $request): Response
    {
        $userId = $this->currentUserId();
        $this->expiry->expireForUser($userId);

        return $this->view('member/payments/index', [
            'title' => __('payments.title'),
            'paginator' => $this->payments->paginate($this->payments->forUserQuery($userId), max(1, (int) $request->query('page', 1)), self::PER_PAGE),
        ]);
    }

    public function show(string $invoice): Response
    {
        $userId = $this->currentUserId();
        $this->expiry->expireForUser($userId);
        $payment = $this->payments->findForUserByInvoice($userId, $invoice) ?? throw new RecordNotFoundException();

        return $this->view('member/payments/show', [
            'title' => __('payments.detail.title', ['invoice' => $payment['invoice_number']]),
            'payment' => $payment,
            'proofs' => $this->proofs->forPayment((int) $payment['id']),
            'periods' => $this->periods->forPayment((int) $payment['id']),
            'canUpload' => $this->proofService->canUpload($payment),
            'canCancel' => $this->proofService->canCancel($payment),
            'maxUploads' => PaymentProofService::MAX_UPLOADS,
        ]);
    }

    public function cancel(string $invoice): Response
    {
        $this->proofService->cancel($this->currentUserId(), $invoice);
        $this->flash('success', __('payments.cancelled'));

        return $this->redirectToRoute('member.payments.show', ['invoice' => $invoice]);
    }
}
