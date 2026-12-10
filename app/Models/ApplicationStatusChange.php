<?php

namespace App\Models;

use Database\Factories\ApplicationStatusChangeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['actor_id', 'status', 'remarks'])]
class ApplicationStatusChange extends Model
{
    /** @use HasFactory<ApplicationStatusChangeFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['remarks' => 'encrypted'];
    }
}
