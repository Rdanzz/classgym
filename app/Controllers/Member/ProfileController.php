<?php

declare(strict_types=1);

namespace App\Controllers\Member;

use App\Controllers\Controller;
use App\Core\Exceptions\NotFoundHttpException;
use App\Core\Http\FileResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Routing\UrlGenerator;
use App\Enums\Gender;
use App\Services\Auth\EmailVerificationService;
use App\Services\Member\ProfileService;
use App\Validators\Member\PhotoValidator;
use App\Validators\Member\ProfileValidator;

final class ProfileController extends Controller
{
    public function __construct(
        private readonly ProfileService $profiles,
        private readonly EmailVerificationService $emailVerification,
        private readonly UrlGenerator $urls,
    ) {
    }

    public function show(): Response
    {
        $userId = $this->currentUserId();
        $profile = $this->profiles->profileOf($userId);

        return $this->view('member/profile', [
            'title' => __('profile.title'),
            'profile' => $profile,
            'genderLabel' => Gender::from((string) $profile['gender'])->label(),
            'pendingEmail' => $this->emailVerification->pendingEmailChange($userId),
        ]);
    }

    public function update(Request $request): Response
    {
        $userId = $this->currentUserId();
        $data = $this->validateWith($request, new ProfileValidator($this->profiles->isComplete($userId)));

        $this->profiles->update($userId, $data);
        $this->flash('success', __('profile.updated'));

        return $this->redirectToRoute('member.profile');
    }

    public function complete(): Response
    {
        $userId = $this->currentUserId();

        if ($this->profiles->isComplete($userId)) {
            return $this->redirectToRoute('member.profile');
        }

        return $this->view('member/profile-complete', [
            'title' => __('profile.complete.title'),
            'profile' => $this->profiles->profileOf($userId),
        ]);
    }

    public function storeCompletion(Request $request): Response
    {
        $userId = $this->currentUserId();
        $data = $this->validateWith($request, new ProfileValidator(true, false));

        $this->profiles->update($userId, $data);
        $this->flash('success', __('profile.complete.done'));

        $target = $this->session()->pull(ProfileService::COMPLETION_REDIRECT_KEY);

        if (is_string($target) && str_starts_with($target, $this->urls->basePath() . '/member/') && !str_contains($target, '\\')) {
            return $this->redirect($target);
        }

        return $this->redirectToRoute('member.profile');
    }

    public function updatePhoto(Request $request, PhotoValidator $validator): Response
    {
        $data = $this->validateWith($request, $validator);

        $this->profiles->updatePhoto($this->currentUserId(), $data['photo']);
        $this->flash('success', __('profile.photo.updated'));

        return $this->redirectToRoute('member.profile');
    }

    public function showPhoto(): Response
    {
        $file = $this->profiles->photoFile($this->currentUserId()) ?? throw new NotFoundHttpException();

        return new FileResponse($file['path'], $file['mime'], 'profile-photo');
    }
}
