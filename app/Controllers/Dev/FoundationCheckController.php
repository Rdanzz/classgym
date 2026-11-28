<?php

declare(strict_types=1);

namespace App\Controllers\Dev;

use App\Controllers\Controller;
use App\Core\Exceptions\ForbiddenHttpException;
use App\Core\Exceptions\HttpException;
use App\Core\Exceptions\NotFoundHttpException;
use App\Core\Exceptions\TokenMismatchException;
use App\Core\Exceptions\TooManyRequestsHttpException;
use App\Core\Exceptions\UnauthorizedHttpException;
use App\Core\Exceptions\ValidationException;
use App\Core\Http\Request;
use App\Core\Http\Response;
use RuntimeException;

final class FoundationCheckController extends Controller
{
    public function show(): Response
    {
        return $this->view('dev/foundation');
    }

    public function submit(Request $request): Response
    {
        $validated = $this->validate($request, [
            'name' => 'required|string|person_name|between:3,100',
            'email' => 'required|email',
            'phone' => 'required|phone_id',
            'note' => 'nullable|string|plain_text|max:500',
        ]);

        $this->flash('success', __('dev.foundation.success', ['name' => $validated['name']]));

        return $this->redirectToRoute('dev.foundation');
    }

    public function error(string $status): Response
    {
        throw match ((int) $status) {
            401 => new UnauthorizedHttpException(),
            403 => new ForbiddenHttpException(),
            404 => new NotFoundHttpException(),
            419 => new TokenMismatchException(),
            422 => ValidationException::withMessages(['name' => __('dev.foundation.sample_error')]),
            429 => new TooManyRequestsHttpException(120),
            500 => new RuntimeException('Simulated failure for the error page check.'),
            default => new HttpException(500),
        };
    }
}
