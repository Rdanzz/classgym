<?php

declare(strict_types=1);

namespace App\Controllers\Member;

use App\Controllers\Controller;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Services\Content\TestimonialService;
use App\Validators\Member\TestimonialValidator;

final class TestimonialController extends Controller
{
    public function __construct(private readonly TestimonialService $testimonials)
    {
    }

    public function show(): Response
    {
        $userId = $this->currentUserId();

        return $this->view('member/testimonial', [
            'title' => __('testimonials.member.title'),
            'testimonial' => $this->testimonials->findForUser($userId),
            'canWrite' => $this->testimonials->canWrite($userId),
        ]);
    }

    public function save(Request $request, TestimonialValidator $validator): Response
    {
        $data = $this->validateWith($request, $validator);
        $this->testimonials->save($this->currentUserId(), (int) $data['rating'], $data['content']);
        $this->flash('success', __('testimonials.member.saved'));

        return $this->redirectToRoute('member.testimonial');
    }
}
