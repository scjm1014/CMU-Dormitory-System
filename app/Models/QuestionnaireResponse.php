<?php

namespace App\Models;

use Database\Factories\QuestionnaireResponseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['criterion', 'response', 'importance'])]
class QuestionnaireResponse extends Model
{
    /** @use HasFactory<QuestionnaireResponseFactory> */
    use HasFactory;

    public const CRITERIA = [
        'sleep' => ['Sleep habits', ['before_11' => 'Before 11:00 PM', 'before_midnight' => 'Before midnight', 'after_midnight' => 'After midnight']],
        'cleanliness' => ['Cleanliness', ['clean' => 'Prefers a clean place', 'messy' => 'Prefers a messy place', 'indifferent' => 'Indifferent']],
        'smoking' => ['Smoking habits', []],
        'environment' => ['Room environment', ['quiet' => 'Quiet and study-oriented', 'social' => 'Social', 'mixed' => 'Combination of social and quiet']],
        'study' => ['Study habits', ['inside' => 'Studies inside the room', 'outside' => 'Studies outside the room', 'both' => 'Both']],
    ];

    public const IMPORTANCE = [
        1 => 'Very important',
        2 => 'Important',
        3 => 'Moderately important',
        4 => 'Slightly important',
        5 => 'Of little importance',
    ];

    public $timestamps = false;

    protected function casts(): array
    {
        return ['response' => 'encrypted:array', 'importance' => 'encrypted'];
    }
}
