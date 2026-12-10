<?php

namespace App\Models;

use Database\Factories\MatchingRunFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['dormitory_id', 'created_by', 'result', 'reviews'])]
class MatchingRun extends Model
{
    /** @use HasFactory<MatchingRunFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['result' => 'encrypted:array', 'reviews' => 'encrypted:array'];
    }

    public function dormitory(): BelongsTo
    {
        return $this->belongsTo(Dormitory::class);
    }
}
