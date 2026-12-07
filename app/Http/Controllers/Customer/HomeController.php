<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\Customer\HomeService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(private HomeService $homeService) {}

    public function index(): View
    {
        return view('customer.home', $this->homeService->landingData());
    }
}
