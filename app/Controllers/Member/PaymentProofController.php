<?php

declare(strict_types=1);

namespace App\Controllers\Member;

use App\Controllers\Controller;
use App\Core\Http\FileResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Services\Payment\PaymentProofService;
use App\Validators\Member\PaymentProofValidator;

final class PaymentProofController extends Controller
{
    public function __construct(private readonly PaymentProofService $proofs)
    {
    }

    public function store(Request $request, PaymentProofValidator $validator, string $invoice): Response
    {
        $data = $this->validateWith($request, $validator);
        $this->proofs->upload($this->currentUserId(), $invoice, $data['proof'], $data);

        $this->flash('success', __('payments.proof_uploaded'));

        return $this->redirectToRoute('member.payments.show', ['invoice' => $invoice]);
    }

    public function show(string $invoice, string $attempt): Response
    {
        $file = $this->proofs->proofFileForUser($this->currentUserId(), $invoice, (int) $attempt);

        return new FileResponse($file['path'], $file['mime'], $file['name']);
    }
}
