<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Customer\Concerns\RendersShopPages;
use App\Services\Customer\HomeService;
use Illuminate\View\View;

class HomeController extends Controller
{
    use RendersShopPages;

    public function __construct(private HomeService $homeService) {}

    public function index(): View
    {
        return $this->shopView('home', $this->homeService->landingData());
    }
}
