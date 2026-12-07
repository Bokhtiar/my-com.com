<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\Platform\StoreService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(private StoreService $stores) {}

    public function index(): View
    {
        return view('platform.home', ['demo' => $this->stores->demo()]);
    }
}
