<?php

namespace Database\Factories;

use App\Models\Bill;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class PaymentFactory extends Factory
{
    public function definition(): array
    {
        $reference = fake()->unique()->bothify('REF-######??');

        return [
            'bill_id' => Bill::factory(), 'recorded_by' => User::factory(),
            'method' => 'gcash', 'status' => Payment::REVIEW,
            'transaction_reference' => $reference, 'reference_digest' => hash('sha256', $reference),
            'payment_date' => now()->toDateString(),
        ];
    }
}
