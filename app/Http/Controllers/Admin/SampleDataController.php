<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\SampleDataService;
use Illuminate\Http\RedirectResponse;

class SampleDataController extends Controller
{
    public function __construct(private SampleDataService $samples) {}

    public function destroy(): RedirectResponse
    {
        $this->samples->remove();

        return back()->with('success', 'Sample products, categories and banner removed. Your shop is ready for your own products.');
    }
}
