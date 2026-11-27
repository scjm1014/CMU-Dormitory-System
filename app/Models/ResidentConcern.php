<?php

namespace App\Models;

use Database\Factories\ResidentConcernFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'room_assignment_id', 'type', 'subject', 'category', 'description', 'photo_path', 'status', 'priority', 'resolved_at'])]
class ResidentConcern extends Model
{
    /** @use HasFactory<ResidentConcernFactory> */
    use HasFactory;

    public const TYPES = ['maintenance' => 'Maintenance request', 'complaint' => 'Resident complaint'];

    public const CATEGORIES = [
        'maintenance' => ['Plumbing', 'Electrical', 'Furniture', 'Facilities', 'Other'],
        'complaint' => ['Noise', 'Shared spaces', 'Room conduct', 'Services', 'Other'],
    ];

    public const STATUSES = ['submitted' => 'Submitted', 'in_progress' => 'In progress', 'resolved' => 'Resolved'];

    public const PRIORITIES = ['low', 'normal', 'high'];

    protected $attributes = ['status' => 'submitted', 'priority' => 'normal'];

    protected function casts(): array
    {
        return ['subject' => 'encrypted', 'description' => 'encrypted', 'resolved_at' => 'datetime'];
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(RoomAssignment::class, 'room_assignment_id');
    }

    public function updates(): HasMany
    {
        return $this->hasMany(ConcernUpdate::class)->orderBy('id');
    }
}
