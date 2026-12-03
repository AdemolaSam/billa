<?php

use App\Models\Concerns\BelongsToTenant;
use App\Models\Plan;
use App\Models\ProviderEvent;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Challenge C1: tenant isolation.
 *
 * Models that are exempt from the tenant scope, with the reason. User is scoped
 * manually because the tenant in context is derived *from* the user, so a global
 * scope on it would be circular. ProviderEvent is deliberately global: inbound
 * provider events are deduped platform-wide and the tenant is unknown until the
 * payload has been parsed.
 */
const UNSCOPED_BY_DESIGN = [
    User::class,
    ProviderEvent::class,
    Tenant::class,
];

function modelClasses(): array
{
    return collect(File::files(app_path('Models')))
        ->map(fn ($file) => 'App\\Models\\'.$file->getFilenameWithoutExtension())
        ->filter(fn ($class) => class_exists($class) && is_subclass_of($class, Model::class))
        ->values()
        ->all();
}

it('applies the tenant scope to every model with a tenant_id column', function () {
    $missing = [];

    foreach (modelClasses() as $class) {
        if (in_array($class, UNSCOPED_BY_DESIGN, true)) {
            continue;
        }

        $model = new $class;

        if (! Schema::hasColumn($model->getTable(), 'tenant_id')) {
            continue;
        }

        if (! in_array(BelongsToTenant::class, class_uses_recursive($class), true)) {
            $missing[] = $class;
        }
    }

    expect($missing)->toBe([], 'These models have a tenant_id column but no tenant scope: '.implode(', ', $missing));
});

it('hides another tenant\'s rows from reads', function () {
    $mine = Plan::factory()->create();
    $theirs = Plan::factory()->create();

    app(TenantContext::class)->set($mine->tenant_id);

    expect(Plan::pluck('id')->all())->toBe([$mine->id]);
    expect(Plan::find($theirs->id))->toBeNull();
});

it('stamps the tenant in context onto new rows', function () {
    $tenant = Tenant::factory()->create();

    app(TenantContext::class)->runAs($tenant->id, function () use ($tenant) {
        $plan = Plan::create([
            'code' => 'starter',
            'name' => 'Starter',
            'included_units' => 1_000,
            'overage_unit_amount' => 100,
            'active' => true,
        ]);

        expect($plan->tenant_id)->toBe($tenant->id);
    });
});

it('refuses to create a tenant-owned row with no tenant in context', function () {
    app(TenantContext::class)->forget();

    expect(fn () => Plan::create([
        'code' => 'orphan',
        'name' => 'Orphan',
        'included_units' => 1,
        'overage_unit_amount' => 1,
        'active' => true,
    ]))->toThrow(RuntimeException::class);
});

it('ignores a tenant_id supplied in request input', function () {
    $tenant = Tenant::factory()->create();
    $attacker = Tenant::factory()->create();

    app(TenantContext::class)->runAs($tenant->id, function () use ($attacker) {
        $plan = Plan::create([
            'tenant_id' => $attacker->id,
            'code' => 'spoof',
            'name' => 'Spoof',
            'included_units' => 1,
            'overage_unit_amount' => 1,
            'active' => true,
        ]);

        expect($plan->tenant_id)->not->toBe($attacker->id);
    });
})->and(fn () => app(TenantContext::class)->forget());

it('restores the previous tenant after runAs', function () {
    $context = app(TenantContext::class);
    $context->set('outer');

    $context->runAs('inner', fn () => expect($context->id())->toBe('inner'));

    expect($context->id())->toBe('outer');
});
