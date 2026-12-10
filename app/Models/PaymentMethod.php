<?php

namespace App\Models;

use Database\Factories\PaymentMethodFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'instructions', 'qr_path', 'is_active'])]
class PaymentMethod extends Model
{
    /** @use HasFactory<PaymentMethodFactory> */
    use HasFactory;

    public const LABELS = ['qr_ph' => 'QR Ph', 'gcash' => 'GCash', 'bank_transfer' => 'Bank transfer', 'cashier' => 'Cashier'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
