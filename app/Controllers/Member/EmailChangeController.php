<?php

declare(strict_types=1);

namespace App\Controllers\Member;

use App\Controllers\Controller;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Services\Auth\EmailVerificationService;
use App\Validators\Member\EmailChangeValidator;

final class EmailChangeController extends Controller
{
    public function __construct(private readonly EmailVerificationService $emailVerification)
    {
    }

    public function update(Request $request, EmailChangeValidator $validator): Response
    {
        $data = $this->validateWith($request, $validator);

        $this->emailVerification->requestEmailChange($this->currentUserId(), $data['new_email'], $data['email_password']);
        $this->flash('success', __('profile.email.requested', ['email' => $data['new_email']]));

        return $this->redirectToRoute('member.profile');
    }
}
