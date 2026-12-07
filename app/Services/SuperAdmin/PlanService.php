<?php

namespace App\Services\SuperAdmin;

use App\Models\Plan;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class PlanService
{
    public function __construct(private AuditService $audit) {}

    public function all(): Collection
    {
        return Plan::ordered()->withCount('stores')->get();
    }

    public function create(array $data): Plan
    {
        $plan = Plan::create($data + ['slug' => $this->slug($data['name'])]);
        $this->audit->log('plan.created', null, ['plan' => $plan->name, 'price' => (float) $plan->price_monthly]);

        return $plan;
    }

    /** New prices apply to new invoices; invoices already made keep their amount */
    public function update(Plan $plan, array $data): void
    {
        $plan->update($data);
        $this->audit->log('plan.updated', null, ['plan' => $plan->name, 'price' => (float) $plan->price_monthly]);
    }

    private function slug(string $name): string
    {
        $base = Str::slug($name) ?: 'plan';
        $slug = $base;
        for ($i = 2; Plan::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
