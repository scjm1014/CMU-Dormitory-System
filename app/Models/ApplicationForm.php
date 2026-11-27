<?php

namespace App\Models;

use Database\Factories\ApplicationFormFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['version', 'revision', 'title', 'sections'])]
class ApplicationForm extends Model
{
    /** @use HasFactory<ApplicationFormFactory> */
    use HasFactory;

    public const TYPES = [
        'text' => 'Short text',
        'textarea' => 'Long text',
        'number' => 'Number',
        'date' => 'Date',
        'select' => 'Dropdown',
        'radio' => 'Multiple choice',
        'checkboxes' => 'Checkboxes',
        'boolean' => 'Yes or no',
        'file' => 'File upload',
    ];

    public const CHOICE_TYPES = ['select', 'radio', 'checkboxes'];

    protected function casts(): array
    {
        return ['sections' => 'array'];
    }
}
