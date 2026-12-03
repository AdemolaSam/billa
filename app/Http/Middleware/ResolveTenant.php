<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Puts the authenticated user's tenant into context for the rest of the request.
 *
 * Must run after the authentication middleware. Everything downstream — the
 * TenantScope on reads, the creating hook on writes — depends on this.
 */
class ResolveTenant
{
    public function __construct(private TenantContext $tenant) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($user = $request->user()) {
            $this->tenant->set($user->tenant_id);
        }

        return $next($request);
    }
}
