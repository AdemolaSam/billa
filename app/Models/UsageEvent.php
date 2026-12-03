<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UsageEvent extends Model
{
    use BelongsToTenant, HasUuids;

    protected $fillable = ['subscription_id', 'quantity', 'occured_at', 'idempotency_key'];

    protected $casts = [
        'occured_at' => 'date',
    ];

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }
}
