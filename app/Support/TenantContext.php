<?php

namespace App\Support;

use Closure;

/**
 * Holds the tenant that the current request, job or command is acting as.
 *
 * Bound as a singleton, so it lives for exactly one request / job lifecycle.
 * HTTP requests have it set by the ResolveTenant middleware; queued jobs and
 * console commands must set it themselves, because they have no authenticated
 * user to derive it from.
 */
class TenantContext
{
    private ?string $tenantId = null;

    public function set(?string $tenantId): void
    {
        $this->tenantId = $tenantId;
    }

    public function id(): ?string
    {
        return $this->tenantId;
    }

    public function hasTenant(): bool
    {
        return $this->tenantId !== null;
    }

    public function forget(): void
    {
        $this->tenantId = null;
    }

    /**
     * Run the callback as the given tenant, then restore the previous one.
     *
     * This is how queued jobs, scheduled commands, seeders and tests enter a
     * tenant. Nesting is safe.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public function runAs(?string $tenantId, Closure $callback): mixed
    {
        $previous = $this->tenantId;
        $this->tenantId = $tenantId;

        try {
            return $callback();
        } finally {
            $this->tenantId = $previous;
        }
    }
}
