<?php

namespace App\Services\SuperAdmin;

use App\Models\PlatformAuditLog;
use App\Models\Store;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AuditService
{
    public function log(string $action, ?Store $store = null, array $details = []): void
    {
        PlatformAuditLog::create([
            'platform_admin_id' => auth('super')->id(),
            'store_id' => $store?->id,
            'action' => $action,
            'details' => $details ?: null,
            'ip' => request()->ip(),
        ]);
    }

    public function paginate(?int $storeId = null, int $perPage = 30): LengthAwarePaginator
    {
        return PlatformAuditLog::with(['admin:id,name', 'store:id,name,subdomain'])
            ->when($storeId, fn ($q) => $q->where('store_id', $storeId))
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }
}
