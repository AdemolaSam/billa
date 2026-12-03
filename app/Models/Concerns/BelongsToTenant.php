<?php

namespace App\Models\Concerns;

use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

/**
 * Makes a model tenant-owned: reads are filtered to the tenant in context and
 * writes have `tenant_id` stamped on automatically.
 *
 * This is the single place tenant isolation is implemented (challenge C1).
 * Nothing outside this trait should ever assign `tenant_id`, which is why
 * `tenant_id` is deliberately absent from these models' `$fillable`.
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function (Model $model): void {
            if ($model->getAttribute('tenant_id') !== null) {
                return;
            }

            $tenantId = app(TenantContext::class)->id();

            if ($tenantId === null) {
                throw new RuntimeException(sprintf(
                    'Refusing to create [%s] with no tenant in context. Wrap the write in TenantContext::runAs().',
                    static::class
                ));
            }

            $model->setAttribute('tenant_id', $tenantId);
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
