<?php

namespace App\Http\Middleware;

use App\Services\Admin\AuthService;
use App\Tenancy\CurrentStore;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A logged-in user may open this store's admin panel only if they work in this store.
 * (Also logs out someone who was removed from the store.)
 */
class EnsureStoreMember
{
    public function __construct(private CurrentStore $store, private AuthService $auth) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('admin');

        if ($user && ! $user->belongsToStore($this->store->get())) {
            $this->auth->logout();

            return redirect()->route('admin.login')->with('error', 'You do not have access to this store.');
        }

        return $next($request);
    }
}
