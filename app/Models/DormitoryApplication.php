<?php

namespace App\Models;

use Database\Factories\DormitoryApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['application_form_id', 'status', 'answers', 'recommendation_dormitory_id'])]
class DormitoryApplication extends Model
{
    /** @use HasFactory<DormitoryApplicationFactory> */
    use HasFactory;

    public const SUBMITTED = 'submitted';

    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    protected function casts(): array
    {
        return ['answers' => 'encrypted:array'];
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(ApplicationForm::class, 'application_form_id');
    }

    public function questionnaire(): HasMany
    {
        return $this->hasMany(QuestionnaireResponse::class);
    }

    public function history(): HasMany
    {
        return $this->hasMany(ApplicationStatusChange::class)->orderBy('id');
    }
}
