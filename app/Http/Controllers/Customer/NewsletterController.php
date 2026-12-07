<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\NewsletterRequest;
use App\Services\Customer\NewsletterService;
use Illuminate\Http\RedirectResponse;

class NewsletterController extends Controller
{
    public function __construct(private NewsletterService $newsletter) {}

    public function store(NewsletterRequest $request): RedirectResponse
    {
        $isNew = $this->newsletter->subscribe($request->validated('email'));

        return back()->with('success', $isNew
            ? 'Thanks for subscribing! Offers will reach your inbox.'
            : 'You are already subscribed.');
    }
}
