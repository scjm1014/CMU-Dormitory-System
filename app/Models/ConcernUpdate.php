<?php

namespace App\Models;

use Database\Factories\ConcernUpdateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['actor_id', 'status', 'remarks', 'resolution'])]
class ConcernUpdate extends Model
{
    /** @use HasFactory<ConcernUpdateFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['remarks' => 'encrypted', 'resolution' => 'encrypted'];
    }
}
