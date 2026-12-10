<?php

namespace App\Models;

use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['bill_id', 'recorded_by', 'reviewed_by', 'method', 'status', 'transaction_reference', 'reference_digest', 'proof_path', 'payment_date', 'reviewed_at', 'remarks'])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    public const REVIEW = 'for_verification';

    public const VERIFIED = 'verified';

    public const REJECTED = 'rejected';

    protected function casts(): array
    {
        return ['transaction_reference' => 'encrypted', 'remarks' => 'encrypted', 'payment_date' => 'date', 'reviewed_at' => 'datetime'];
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class);
    }
}
