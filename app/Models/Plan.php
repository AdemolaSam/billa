<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    use BelongsToTenant, HasFactory, HasUuids;

    protected $fillable = ['code', 'name', 'included_units', 'overage_unit_amount', 'active'];
}
