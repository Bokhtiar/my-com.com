<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\SuperAdmin\AuditService;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function index(): View
    {
        return view('super-admin.audit.index', ['logs' => $this->audit->paginate()]);
    }
}
