<?php

namespace App\Models;

use Database\Factories\RoomAssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['bed_id', 'user_id', 'dormitory_application_id', 'assigned_by', 'ended_by', 'ended_at', 'remarks'])]
class RoomAssignment extends Model
{
    /** @use HasFactory<RoomAssignmentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['ended_at' => 'datetime', 'remarks' => 'encrypted'];
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereNull('ended_at');
    }

    public function bed(): BelongsTo
    {
        return $this->belongsTo(Bed::class);
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
