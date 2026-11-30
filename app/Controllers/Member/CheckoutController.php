<?php

declare(strict_types=1);

namespace App\Controllers\Member;

use App\Controllers\Controller;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Services\Payment\CheckoutService;
use App\Validators\Member\CheckoutValidator;

final class CheckoutController extends Controller
{
    public function __construct(private readonly CheckoutService $checkout)
    {
    }

    public function show(string $planId): Response
    {
        $plan = $this->checkout->findPurchasablePlan((int) $planId);
        $runningInvoice = $this->checkout->runningInvoiceForCategory($this->currentUserId(), (int) $plan['category_id']);

        if ($runningInvoice !== null) {
            $this->flash('info', __('payments.running_exists', ['category' => $plan['category_name']]));

            return $this->redirectToRoute('member.payments.show', ['invoice' => $runningInvoice]);
        }

        return $this->view('member/checkout', [
            'title' => __('payments.checkout.title'),
            'plan' => $plan,
            'bankAccounts' => $this->checkout->activeBankAccounts(),
        ]);
    }

    public function store(Request $request, CheckoutValidator $validator, string $planId): Response
    {
        $data = $this->validateWith($request, $validator);
        $invoice = $this->checkout->checkout($this->currentUserId(), (int) $planId, (int) $data['bank_account_id']);

        $this->flash('success', __('payments.checkout.created'));

        return $this->redirectToRoute('member.payments.show', ['invoice' => $invoice]);
    }
}
