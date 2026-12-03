<?php

namespace App\Models;

use App\Enums\InvoiceLineType;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\InvoiceLineFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceLine extends Model
{
    /** @use HasFactory<InvoiceLineFactory> */
    use BelongsToTenant, HasFactory, HasUuids;

    protected $fillable = ['invoice_id', 'type', 'description', 'quantity', 'unit_amount', 'amount'];

    protected $casts = [
        'type' => InvoiceLineType::class,
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
