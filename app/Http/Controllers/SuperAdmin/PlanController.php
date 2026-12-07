<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\PlanRequest;
use App\Models\Plan;
use App\Services\SuperAdmin\PlanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function __construct(private PlanService $plans) {}

    public function index(): View
    {
        return view('super-admin.plans.index', ['plans' => $this->plans->all()]);
    }

    public function store(PlanRequest $request): RedirectResponse
    {
        $plan = $this->plans->create($request->validated());

        return back()->with('success', "{$plan->name} plan added.");
    }

    public function update(PlanRequest $request, Plan $plan): RedirectResponse
    {
        $this->plans->update($plan, $request->validated());

        return back()->with('success', "{$plan->name} plan saved. New prices apply to new invoices.");
    }
}
