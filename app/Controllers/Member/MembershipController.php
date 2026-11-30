<?php

declare(strict_types=1);

namespace App\Controllers\Member;

use App\Controllers\Controller;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Models\PaymentModel;
use App\Services\Content\PublicSiteService;
use App\Services\Membership\MembershipService;
use App\Services\Payment\PaymentExpiryService;

final class MembershipController extends Controller
{
    public function __construct(
        private readonly PublicSiteService $site,
        private readonly MembershipService $memberships,
        private readonly PaymentModel $payments,
        private readonly PaymentExpiryService $expiry,
    ) {
    }

    public function index(Request $request): Response
    {
        $userId = $this->currentUserId();
        $this->expiry->expireForUser($userId);

        $membershipsByCategory = [];

        foreach ($this->memberships->forUser($userId) as $membership) {
            $membershipsByCategory[(int) $membership['category_id']] = $membership;
        }

        $runningByCategory = [];

        foreach ($this->payments->runningForUser($userId) as $payment) {
            $runningByCategory[(int) $payment['category_id']] = $payment;
        }

        $highlight = $request->query('category');

        return $this->view('member/memberships/index', [
            'title' => __('payments.memberships.title'),
            'pricing' => $this->site->pricingByCategory(),
            'membershipsByCategory' => $membershipsByCategory,
            'runningByCategory' => $runningByCategory,
            'highlightSlug' => is_string($highlight) ? $highlight : null,
        ]);
    }
}
