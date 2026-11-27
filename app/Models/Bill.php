<?php

namespace App\Models;

use Database\Factories\BillFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'dormitory_id', 'created_by', 'reference', 'description', 'amount_centavos', 'due_date'])]
class Bill extends Model
{
    /** @use HasFactory<BillFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['due_date' => 'date', 'amount_centavos' => 'integer'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function dormitory(): BelongsTo
    {
        return $this->belongsTo(Dormitory::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest('id');
    }

    public function status(): string
    {
        $statuses = $this->payments->pluck('status');
        if ($statuses->contains(Payment::VERIFIED)) {
            return 'Verified';
        }
        if ($statuses->contains(Payment::REVIEW)) {
            return 'For verification';
        }

        return $this->due_date->toDateString() < now('Asia/Manila')->toDateString() ? 'Overdue' : 'Pending';
    }

    public function formattedAmount(): string
    {
        return number_format($this->amount_centavos / 100, 2);
    }
}
